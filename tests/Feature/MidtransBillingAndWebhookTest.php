<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class MidtransBillingAndWebhookTest extends TestCase
{
    use CreatesTenantUsers;

    private function signWebhook(string $orderNumber, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderNumber.$statusCode.$grossAmount.$serverKey);
    }

    public function test_checkout_creates_order_and_payment_with_midtrans_snap_and_blocks_free_plan(): void
    {
        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123',
            ], 201),
        ]);

        ['user' => $user, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($user, $tenant);

        $freePlan = Plan::where('slug', 'starter-free')->firstOrFail();
        $personalPlan = Plan::where('slug', 'personal')->firstOrFail();

        // Paket gratis ditolak pada checkout
        $this->post(route('app.billing.checkout'), [
            'plan_id' => $freePlan->id,
        ])->assertSessionHasErrors(['plan_id']);

        // Checkout paket berbayar berhasil membuat Order + Payment + Snap token
        $response = $this->post(route('app.billing.checkout'), [
            'plan_id' => $personalPlan->id,
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('app.billing.orders.show', $order));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame($personalPlan->price, $order->amount);
        $this->assertSame('snap-token-123', $order->snap_token);

        $payment = Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame('midtrans', $payment->gateway);

        $this->get(route('app.billing.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Bayar Sekarang (Midtrans)');
    }

    public function test_webhook_verifies_signature_activates_subscription_and_is_idempotent(): void
    {
        $serverKey = 'SB-Mid-server-secret';
        config(['services.midtrans.server_key' => $serverKey]);

        ['tenant' => $tenant] = $this->createTenantWithUser();
        $plan = Plan::where('slug', 'personal')->firstOrFail();

        $order = Order::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'order_number' => 'ORD-TEST-001',
            'amount' => $plan->price,
            'status' => OrderStatus::Pending,
        ]);

        $grossAmount = (string) $plan->price.'.00';

        // Signature tidak valid -> 403
        $this->postJson(route('api.public.webhooks.midtrans'), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        $payload = [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-1001',
            'payment_type' => 'bank_transfer',
            'signature_key' => $this->signWebhook($order->order_number, '200', $grossAmount, $serverKey),
        ];

        // Webhook sukses pertama -> aktifkan langganan
        $this->postJson(route('api.public.webhooks.midtrans'), $payload)
            ->assertOk()
            ->assertJsonPath('order_status', 'paid');

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->subscription_id);

        $subscription = Subscription::withoutGlobalScopes()->findOrFail($order->subscription_id);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame($plan->id, $subscription->plan_id);

        // Replay webhook yang sama (idempoten) -> tidak membuat langganan ganda
        $this->postJson(route('api.public.webhooks.midtrans'), $payload)
            ->assertOk()
            ->assertJsonPath('order_status', 'paid');

        $this->assertSame(1, Subscription::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());
    }

    public function test_webhook_handles_failed_expired_and_admin_manual_refund_cancels_subscription(): void
    {
        $serverKey = 'SB-Mid-server-secret';
        config(['services.midtrans.server_key' => $serverKey]);

        ['tenant' => $tenant] = $this->createTenantWithUser();
        $plan = Plan::where('slug', 'wo-pro')->firstOrFail();
        $grossAmount = (string) $plan->price.'.00';

        // 1. Failed (deny)
        $failedOrder = Order::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'order_number' => 'ORD-FAIL-001',
            'amount' => $plan->price,
            'status' => OrderStatus::Pending,
        ]);

        $this->postJson(route('api.public.webhooks.midtrans'), [
            'order_id' => $failedOrder->order_number,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'deny',
            'signature_key' => $this->signWebhook($failedOrder->order_number, '202', $grossAmount, $serverKey),
        ])->assertOk()->assertJsonPath('order_status', 'failed');

        $this->assertSame(OrderStatus::Failed, $failedOrder->fresh()->status);
        $this->assertNull($failedOrder->fresh()->subscription_id);

        // 2. Expired
        $expiredOrder = Order::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'order_number' => 'ORD-EXP-001',
            'amount' => $plan->price,
            'status' => OrderStatus::Pending,
        ]);

        $this->postJson(route('api.public.webhooks.midtrans'), [
            'order_id' => $expiredOrder->order_number,
            'status_code' => '407',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'expire',
            'signature_key' => $this->signWebhook($expiredOrder->order_number, '407', $grossAmount, $serverKey),
        ])->assertOk()->assertJsonPath('order_status', 'expired');

        $this->assertSame(OrderStatus::Expired, $expiredOrder->fresh()->status);

        // 3. Paid lalu refund manual oleh super-admin -> langganan dibatalkan otomatis
        $paidOrder = Order::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'order_number' => 'ORD-REF-001',
            'amount' => $plan->price,
            'status' => OrderStatus::Pending,
        ]);

        $this->postJson(route('api.public.webhooks.midtrans'), [
            'order_id' => $paidOrder->order_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $this->signWebhook($paidOrder->order_number, '200', $grossAmount, $serverKey),
        ])->assertOk();

        $paidOrder->refresh();
        $superAdmin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('admin.orders.refund', $paidOrder->id), [
                'reason' => 'Permintaan refund pelanggan',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $paidOrder->refresh();
        $this->assertSame(OrderStatus::Refunded, $paidOrder->status);
        $this->assertSame('Permintaan refund pelanggan', $paidOrder->refund_reason);

        $subscription = Subscription::withoutGlobalScopes()->findOrFail($paidOrder->subscription_id);
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->status);
        $this->assertNotNull($subscription->cancelled_at);

        $payment = Payment::withoutGlobalScopes()->where('order_id', $paidOrder->id)->firstOrFail();
        $this->assertSame(PaymentStatus::Refunded, $payment->status);
    }

    public function test_tenant_isolation_prevents_viewing_foreign_tenant_orders(): void
    {
        ['tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $userB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $plan = Plan::where('slug', 'personal')->firstOrFail();
        $orderA = Order::create([
            'tenant_id' => $tenantA->id,
            'plan_id' => $plan->id,
            'order_number' => 'ORD-TENANT-A',
            'amount' => $plan->price,
            'status' => OrderStatus::Pending,
        ]);

        $this->actingAsTenant($userB, $tenantB)
            ->get(route('app.billing.orders.show', $orderA))
            ->assertNotFound();
    }
}
