<?php

namespace App\Exports;

use App\Models\CheckIn;
use App\Models\Event;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CheckInsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        protected Event $event,
    ) {}

    public function collection(): Collection
    {
        return CheckIn::with(['guest.category', 'session', 'operator'])
            ->where('tenant_id', $this->event->tenant_id)
            ->where('event_id', $this->event->id)
            ->orderBy('checked_at')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Sesi Acara',
            'Nama Tamu',
            'Kategori',
            'Pax Hadir',
            'Metode',
            'Waktu Scan (Klien)',
            'Waktu Diterima (Server)',
            'Operator',
            'Perangkat',
            'Catatan',
        ];
    }

    /**
     * @param  CheckIn  $checkIn
     * @return list<mixed>
     */
    public function map($checkIn): array
    {
        return [
            $this->escapeCsvCell($checkIn->session?->title ?? '-'),
            $this->escapeCsvCell($checkIn->guest?->name ?? '-'),
            $this->escapeCsvCell($checkIn->guest?->category?->name ?? 'Umum'),
            $checkIn->pax_in,
            $checkIn->method->label(),
            $checkIn->checked_at?->format('Y-m-d H:i:s') ?? '-',
            $checkIn->received_at?->format('Y-m-d H:i:s') ?? '-',
            $this->escapeCsvCell($checkIn->operator?->name ?? '-'),
            $this->escapeCsvCell($checkIn->device_label ?? '-'),
            $this->escapeCsvCell($checkIn->note ?? '-'),
        ];
    }

    /**
     * Proteksi CSV formula injection (OWASP).
     */
    protected function escapeCsvCell(mixed $value): string
    {
        $text = (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
