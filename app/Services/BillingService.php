<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BillingService
{
    public function __construct(
        protected MidtransService $midtrans,
        protected PromoService $promoService,
    ) {}

    public function createOrderForPlan(Tenant $tenant, Plan $plan, ?User $user = null, ?string $promoCode = null): Order
    {
        if (! $plan->is_active) {
            throw new RuntimeException('Paket tidak aktif.');
        }

        if ($plan->price <= 0) {
            throw new RuntimeException('Paket gratis tidak memerlukan checkout pembayaran.');
        }

        $order = DB::transaction(function () use ($tenant, $plan, $user, $promoCode): Order {
            $order = Order::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'user_id' => $user?->id,
                'order_number' => 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'amount' => $plan->price,
                'discount' => 0,
                'status' => OrderStatus::Pending,
                'expires_at' => now()->addHours(24),
            ]);

            $finalAmount = (int) $plan->price;
            $discount = 0;

            if ($promoCode !== null && trim($promoCode) !== '') {
                $promoResult = $this->promoService->reserveForOrder($tenant, $plan, $promoCode, $order);
                $finalAmount = $promoResult['final_amount'];
                $discount = $promoResult['discount'];

                $order->forceFill([
                    'amount' => $finalAmount,
                    'discount' => $discount,
                ])->save();
            }

            Payment::create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'gateway' => $finalAmount === 0 ? 'promo' : 'midtrans',
                'status' => PaymentStatus::Pending,
                'amount' => $finalAmount,
            ]);

            return $order->load('plan');
        });

        if ($order->amount === 0) {
            return $this->activateManual($order, 'Aktivasi otomatis promo diskon 100%');
        }

        try {
            $snap = $this->midtrans->createSnapTransaction($order, $user);
        } catch (\Throwable $e) {
            $this->promoService->releaseForOrder($order);
            $order->forceFill(['status' => OrderStatus::Failed])->save();
            throw $e;
        }

        $order->update([
            'snap_token' => $snap['token'],
            'snap_redirect_url' => $snap['redirect_url'],
        ]);

        return $order;
    }

    /**
     * Memproses webhook Midtrans secara idempoten.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleMidtransWebhook(array $payload): ?Order
    {
        $orderNumber = (string) ($payload['order_id'] ?? '');
        if ($orderNumber === '') {
            return null;
        }

        return DB::transaction(function () use ($orderNumber, $payload): ?Order {
            // Webhook berasal dari gateway eksternal lintas tenant; kunci baris order agar pemrosesan idempoten
            $order = Order::withoutGlobalScopes()
                ->with('plan')
                ->where('order_number', $orderNumber)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                return null;
            }

            $grossAmount = (int) round((float) ($payload['gross_amount'] ?? 0));
            if ($grossAmount > 0 && $grossAmount !== (int) $order->amount) {
                throw new RuntimeException('Nominal webhook tidak sesuai dengan nilai order.');
            }

            $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
            $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));
            $transactionId = (string) ($payload['transaction_id'] ?? '');
            $paymentType = (string) ($payload['payment_type'] ?? '');

            [$targetOrderStatus, $targetPaymentStatus] = $this->mapMidtransStatus($txStatus, $fraudStatus);

            $payment = Payment::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->where('order_id', $order->id)
                ->latest('id')
                ->first();

            if (! $payment) {
                $payment = Payment::create([
                    'tenant_id' => $order->tenant_id,
                    'order_id' => $order->id,
                    'gateway' => 'midtrans',
                    'amount' => $order->amount,
                    'status' => PaymentStatus::Pending,
                ]);
            }

            $payment->forceFill([
                'transaction_id' => $transactionId !== '' ? $transactionId : $payment->transaction_id,
                'payment_type' => $paymentType !== '' ? $paymentType : $payment->payment_type,
                'raw_payload' => $payload,
            ]);

            if ($targetOrderStatus === OrderStatus::Paid) {
                // Idempoten: jika sudah Paid & sudah punya subscription, jangan buat subscription ganda
                if ($order->status === OrderStatus::Paid && $order->subscription_id !== null) {
                    $payment->save();

                    return $order;
                }

                // Nonaktifkan langganan aktif sebelumnya milik tenant yang sama
                Subscription::withoutGlobalScopes()
                    ->where('tenant_id', $order->tenant_id)
                    ->where('status', SubscriptionStatus::Active->value)
                    ->update(['status' => SubscriptionStatus::Expired->value]);

                $durationDays = max(1, (int) ($order->plan?->duration_days ?? 30));
                $subscription = Subscription::create([
                    'tenant_id' => $order->tenant_id,
                    'plan_id' => $order->plan_id,
                    'status' => SubscriptionStatus::Active,
                    'starts_at' => now(),
                    'ends_at' => now()->addDays($durationDays),
                ]);

                $order->forceFill([
                    'status' => OrderStatus::Paid,
                    'subscription_id' => $subscription->id,
                    'paid_at' => $order->paid_at ?? now(),
                ])->save();

                $payment->forceFill([
                    'status' => PaymentStatus::Settlement,
                    'paid_at' => $payment->paid_at ?? now(),
                ])->save();

                $this->promoService->markUsedForOrder($order);

                return $order;
            }

            if ($targetOrderStatus === OrderStatus::Refunded) {
                $payment->save();

                return $this->refundOrderInternal($order, 'Refund melalui webhook Midtrans');
            }

            // Jangan menimpa order yang sudah Paid/Refunded oleh webhook pending/expired/failed yang datang terlambat
            if (in_array($order->status, [OrderStatus::Paid, OrderStatus::Refunded], true)) {
                $payment->save();

                return $order;
            }

            $order->forceFill(['status' => $targetOrderStatus])->save();
            $payment->forceFill(['status' => $targetPaymentStatus])->save();

            if (in_array($targetOrderStatus, [OrderStatus::Failed, OrderStatus::Expired, OrderStatus::Cancelled], true)) {
                $this->promoService->releaseForOrder($order);
            }

            return $order;
        });
    }

    public function activateManual(Order $order, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($order, $notes): Order {
            $locked = Order::withoutGlobalScopes()
                ->with('plan')
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === OrderStatus::Refunded) {
                throw new RuntimeException('Order yang sudah di-refund tidak dapat diaktifkan kembali.');
            }

            if ($locked->status === OrderStatus::Paid && $locked->subscription_id !== null) {
                $this->promoService->markUsedForOrder($locked);

                return $locked;
            }

            Subscription::withoutGlobalScopes()
                ->where('tenant_id', $locked->tenant_id)
                ->where('status', SubscriptionStatus::Active->value)
                ->update(['status' => SubscriptionStatus::Expired->value]);

            $durationDays = max(1, (int) ($locked->plan?->duration_days ?? 30));
            $subscription = Subscription::create([
                'tenant_id' => $locked->tenant_id,
                'plan_id' => $locked->plan_id,
                'status' => SubscriptionStatus::Active,
                'starts_at' => now(),
                'ends_at' => now()->addDays($durationDays),
            ]);

            $locked->forceFill([
                'status' => OrderStatus::Paid,
                'subscription_id' => $subscription->id,
                'paid_at' => $locked->paid_at ?? now(),
            ])->save();

            $payment = Payment::withoutGlobalScopes()
                ->where('tenant_id', $locked->tenant_id)
                ->where('order_id', $locked->id)
                ->latest('id')
                ->first();

            if ($payment) {
                $payment->forceFill([
                    'payment_type' => $payment->payment_type ?: 'manual_activation',
                    'status' => PaymentStatus::Settlement,
                    'paid_at' => $payment->paid_at ?? now(),
                    'raw_payload' => array_merge($payment->raw_payload ?? [], array_filter([
                        'manual_notes' => $notes,
                        'activated_at' => now()->toIso8601String(),
                    ])),
                ])->save();
            } else {
                Payment::create([
                    'tenant_id' => $locked->tenant_id,
                    'order_id' => $locked->id,
                    'gateway' => 'manual',
                    'payment_type' => 'manual_activation',
                    'status' => PaymentStatus::Settlement,
                    'amount' => $locked->amount,
                    'paid_at' => now(),
                    'raw_payload' => array_filter([
                        'manual_notes' => $notes,
                        'activated_at' => now()->toIso8601String(),
                    ]),
                ]);
            }

            $this->promoService->markUsedForOrder($locked);

            return $locked;
        });
    }

    public function refundManual(Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $locked = Order::withoutGlobalScopes()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === OrderStatus::Refunded) {
                $this->promoService->markUsedForOrder($locked);

                return $locked;
            }

            if ($locked->status !== OrderStatus::Paid) {
                throw new RuntimeException('Hanya order berstatus Lunas yang dapat di-refund.');
            }

            return $this->refundOrderInternal($locked, $reason ?: 'Refund manual oleh admin platform');
        });
    }

    protected function refundOrderInternal(Order $order, ?string $reason = null): Order
    {
        if ($order->status === OrderStatus::Refunded) {
            return $order;
        }

        $order->forceFill([
            'status' => OrderStatus::Refunded,
            'refunded_at' => $order->refunded_at ?? now(),
            'refund_reason' => $reason ?? $order->refund_reason,
        ])->save();

        $this->promoService->releaseForOrder($order);

        Payment::withoutGlobalScopes()
            ->where('tenant_id', $order->tenant_id)
            ->where('order_id', $order->id)
            ->update([
                'status' => PaymentStatus::Refunded->value,
                'refunded_at' => now(),
            ]);

        // Cabut/batalkan langganan terkait secara otomatis saat refund
        if ($order->subscription_id !== null) {
            Subscription::withoutGlobalScopes()
                ->where('tenant_id', $order->tenant_id)
                ->where('id', $order->subscription_id)
                ->update([
                    'status' => SubscriptionStatus::Cancelled->value,
                    'cancelled_at' => now(),
                ]);
        }

        return $order;
    }

    /**
     * @return array{0: OrderStatus, 1: PaymentStatus}
     */
    protected function mapMidtransStatus(string $txStatus, string $fraudStatus): array
    {
        return match ($txStatus) {
            'capture' => $fraudStatus === 'challenge'
                ? [OrderStatus::Pending, PaymentStatus::Pending]
                : [OrderStatus::Paid, PaymentStatus::Settlement],
            'settlement' => [OrderStatus::Paid, PaymentStatus::Settlement],
            'expire' => [OrderStatus::Expired, PaymentStatus::Expired],
            'cancel' => [OrderStatus::Cancelled, PaymentStatus::Cancelled],
            'deny', 'failure' => [OrderStatus::Failed, PaymentStatus::Failed],
            'refund', 'partial_refund' => [OrderStatus::Refunded, PaymentStatus::Refunded],
            default => [OrderStatus::Pending, PaymentStatus::Pending],
        };
    }
}
