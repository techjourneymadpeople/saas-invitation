<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Invitation;
use Illuminate\Support\Str;

class InvitationPublishService
{
    /**
     * Slug sistem yang dicadangkan dan tidak boleh dipakai undangan publik.
     *
     * @var list<string>
     */
    public const RESERVED_SLUGS = [
        'admin',
        'app',
        'api',
        'login',
        'register',
        'logout',
        'forgot-password',
        'reset-password',
        'two-factor-challenge',
        'email',
        'user',
        'storage',
        'up',
        'health',
        'build',
        'images',
        'favicon',
    ];

    public function isReservedSlug(string $slug): bool
    {
        return in_array(Str::lower($slug), self::RESERVED_SLUGS, true);
    }

    public function isSlugAvailable(string $slug, ?int $ignoreInvitationId = null): bool
    {
        $normalized = Str::lower(trim($slug));

        if ($normalized === '' || $this->isReservedSlug($normalized)) {
            return false;
        }

        // Memeriksa keunikan slug undangan secara global lintas tenant (termasuk soft-deleted karena unique index DB)
        return ! Invitation::withoutGlobalScopes()
            ->withTrashed()
            ->where('slug', $normalized)
            ->when($ignoreInvitationId !== null, fn ($q) => $q->where('id', '!=', $ignoreInvitationId))
            ->exists();
    }

    public function suggestAvailableSlug(string $baseSlug, ?int $ignoreInvitationId = null): string
    {
        $clean = Str::slug($baseSlug) ?: 'undangan';
        if ($this->isSlugAvailable($clean, $ignoreInvitationId)) {
            return $clean;
        }

        $counter = 2;
        while (! $this->isSlugAvailable("{$clean}-{$counter}", $ignoreInvitationId)) {
            $counter++;
        }

        return "{$clean}-{$counter}";
    }

    /**
     * Memeriksa kelengkapan data acara dan undangan sebelum diterbitkan.
     *
     * @return list<string> Daftar pesan kekurangan data (kosong jika siap terbit)
     */
    public function validateCompleteness(Event $event, ?Invitation $invitation): array
    {
        $errors = [];

        if (
            in_array($event->status, [EventStatus::Expired, EventStatus::Archived], true)
            || ($event->expires_at !== null && $event->expires_at->isPast())
        ) {
            $errors[] = 'Acara sudah kedaluwarsa atau diarsipkan sehingga undangan tidak dapat diterbitkan.';
        }

        if (! $event->sessions()->exists()) {
            $errors[] = 'Tambahkan minimal satu sesi acara sebelum menerbitkan undangan.';
        }

        if (! $invitation) {
            $errors[] = 'Pengaturan undangan belum dibuat.';

            return $errors;
        }

        if (trim((string) $invitation->title) === '') {
            $errors[] = 'Judul undangan wajib diisi.';
        }

        if (trim((string) $invitation->slug) === '') {
            $errors[] = 'Slug undangan wajib diisi.';
        } elseif ($this->isReservedSlug($invitation->slug)) {
            $suggestion = $this->suggestAvailableSlug($invitation->slug, $invitation->id);
            $errors[] = "Slug '{$invitation->slug}' dicadangkan oleh sistem. Gunakan slug lain, misalnya '{$suggestion}'.";
        } elseif (! $this->isSlugAvailable($invitation->slug, $invitation->id)) {
            $suggestion = $this->suggestAvailableSlug($invitation->slug, $invitation->id);
            $errors[] = "Slug '{$invitation->slug}' sudah dipakai undangan lain. Contoh yang tersedia: '{$suggestion}'.";
        }

        if ($invitation->template_version_id !== null) {
            $version = $invitation->templateVersion;
            if (! $version) {
                $errors[] = 'Versi template yang dipilih tidak ditemukan.';
            } elseif (trim((string) $invitation->custom_html) === '') {
                $content = $invitation->content ?? [];
                foreach ($version->fields ?? [] as $field) {
                    if (! ($field['required'] ?? false)) {
                        continue;
                    }

                    $key = (string) ($field['key'] ?? '');
                    if ($key === '' || str_starts_with($key, 'guest.')) {
                        continue;
                    }

                    $value = data_get($content, $key);
                    if ($value === null || (is_string($value) && trim($value) === '')) {
                        $label = $field['label'] ?? $key;
                        $errors[] = "Kolom wajib '{$label}' pada data undangan belum diisi.";
                    }
                }
            }
        } else {
            $content = $invitation->content ?? [];
            if (trim((string) ($content['theme'] ?? '')) === '') {
                $errors[] = 'Pilih tema atau template undangan terlebih dahulu.';
            }
            if (trim((string) ($content['host_names'] ?? '')) === '') {
                $errors[] = 'Nama mempelai / tuan rumah wajib diisi sebelum menerbitkan undangan.';
            }
        }

        return $errors;
    }
}
