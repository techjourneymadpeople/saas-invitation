<?php

namespace App\Services;

use App\Models\Guest;
use Barryvdh\DomPDF\Facade\Pdf;
use F9WebLtd\QrCode\Facades\QrCode;
use Illuminate\Http\Response;

class GuestQrService
{
    public const VERSION = 'v1';

    public function makePayload(Guest $guest): string
    {
        return $this->makePayloadFromCode($guest->code);
    }

    public function makePayloadFromCode(string $guestCode): string
    {
        $base = self::VERSION.'.'.$guestCode;
        $hmac = $this->sign($base);

        return $base.'.'.$hmac;
    }

    /**
     * Verifikasi tanda tangan HMAC payload QR dan kembalikan kode tamu jika valid.
     */
    public function verifyPayload(string $payload): ?string
    {
        $trimmed = trim($payload);
        $parts = explode('.', $trimmed);

        if (count($parts) !== 3) {
            return null;
        }

        [$version, $guestCode, $providedHmac] = $parts;

        if ($version !== self::VERSION || $guestCode === '' || $providedHmac === '') {
            return null;
        }

        $expectedHmac = $this->sign($version.'.'.$guestCode);

        if (! hash_equals($expectedHmac, $providedHmac)) {
            return null;
        }

        return $guestCode;
    }

    /**
     * Hasilkan QR Code dalam format SVG di server tanpa layanan eksternal.
     */
    public function renderSvg(Guest $guest, int $size = 220): string
    {
        $payload = $this->makePayload($guest);

        return (string) QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->generate($payload);
    }

    /**
     * Hasilkan QR Code dalam format PNG di server untuk unduhan per tamu.
     */
    public function renderPng(Guest $guest, int $size = 400): string
    {
        $payload = $this->makePayload($guest);

        return (string) QrCode::format('png')
            ->size($size)
            ->margin(2)
            ->generate($payload);
    }

    /**
     * Hasilkan tiket QR PDF (DomPDF) per tamu.
     */
    public function downloadPdf(Guest $guest): Response
    {
        $guest->loadMissing(['event', 'category']);
        $svgBase64 = base64_encode($this->renderSvg($guest, 240));

        $pdf = Pdf::loadView('pdf.guest-qr-ticket', [
            'guest' => $guest,
            'event' => $guest->event,
            'svgBase64' => $svgBase64,
        ]);

        return $pdf->download("tiket-qr-{$guest->code}.pdf");
    }

    protected function sign(string $data): string
    {
        return hash_hmac('sha256', $data, (string) config('app.key'));
    }
}
