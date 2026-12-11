<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    public function snapScriptUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Membuat transaksi Midtrans Snap untuk order yang sudah dibuat.
     *
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(Order $order, ?User $user = null): array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('Konfigurasi MIDTRANS_SERVER_KEY belum diisi.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->amount,
            ],
            'item_details' => [
                [
                    'id' => (string) $order->plan_id,
                    'price' => (int) $order->amount,
                    'quantity' => 1,
                    'name' => mb_substr('Paket '.$order->plan?->name, 0, 50),
                ],
            ],
            'customer_details' => array_filter([
                'first_name' => $user?->name ?? 'Pelanggan',
                'email' => $user?->email,
                'phone' => $user?->phone,
            ]),
            'callbacks' => [
                'finish' => route('app.billing.orders.show', $order),
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($this->baseUrl().'/snap/v1/transactions', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat transaksi pembayaran Midtrans.');
        }

        $token = (string) $response->json('token', '');
        $redirectUrl = (string) $response->json('redirect_url', '');

        if ($token === '' && $redirectUrl === '') {
            throw new RuntimeException('Respon Midtrans tidak memuat token atau tautan pembayaran.');
        }

        return [
            'token' => $token,
            'redirect_url' => $redirectUrl,
        ];
    }

    /**
     * Verifikasi signature_key SHA-512 dari webhook Midtrans.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }
}
