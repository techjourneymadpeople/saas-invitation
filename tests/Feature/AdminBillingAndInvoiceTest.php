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
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTenantUsers;
use Tests\TestCase;

class AdminBillingAndInvoiceTest extends TestCase
{
    use CreatesTenantUsers;

    public function test_admin_can_crud_plans_and_non_admin_is_forbidden(): void
    {
        ['user' => $tenantUser, 'tenant' => $tenant] = $this->createTenantWithUser();
        $this->actingAsTenant($tenantUser, $tenant)
            ->get(route('admin.plans.index'))
            ->assertForbidden();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        $this->actingAs($admin)
            ->get(route('admin.plans.index'))
            ->assertOk()
            ->assertSee('Gratis (Starter)');

        // Create plan
        $this->actingAs($admin)
            ->post(route('admin.plans.store'), [
                'name' => 'Paket Enterprise',
                'price' => 599000,
                'duration_days' => 365,
                'max_events' => 25,
                'max_guests_per_event' => 2500,
                'max_media_mb' => 1024,
                'retention_days' => 180,
                'premium_templates' => '1',
                'is_active' => '1',
            ])->assertRedirect(route('admin.plans.index'));

        $plan = Plan::where('slug', 'paket-enterprise')->firstOrFail();
        $this->assertSame(599000, $plan->price);
        $this->assertSame(25, $plan->limit('max_events'));
        $this->assertTrue((bool) $plan->limit('premium_templates'));

        // Edit & update plan
        $this->actingAs($admin)
            ->get(route('admin.plans.edit', $plan))
            ->assertOk()
            ->assertSee('Paket Enterprise');

        $this->actingAs($admin)
            ->put(route('admin.plans.update', $plan), [
                'name' => 'Paket Enterprise Plus',
                'slug' => 'paket-enterprise',
                'price' => 699000,
                'duration_days' => 365,
                'max_events' => 30,
                'max_guests_per_event' => 3000,
                'max_media_mb' => 2048,
                'retention_days' => 365,
                'premium_templates' => '1',
                'is_active' => '1',
            ])->assertRedirect(route('admin.plans.index'));

        $this->assertSame('Paket Enterprise Plus', $plan->fresh()->name);
        $this->assertSame(699000, $plan->fresh()->price);

        // Delete unused plan
        $this->actingAs($admin)
            ->delete(route('admin.plans.destroy', $plan))
            ->assertRedirect(route('admin.plans.index'));

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    public function test_admin_can_list_orders_and_manually_activate_subscription_idempotently(): void
    {
        ['user' => $buyer, 'tenant' => $tenant] = $this->createTenantWithUser();
        $plan = Plan::where('slug', 'personal')->firstOrFail();

        $order = Order::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'user_id' => $buyer->id,
            'order_number' => 'ORD-MANUAL-001',
            'amount' => $plan->price,
            'status' => OrderStatus::Pending,
        ]);

        Payment::create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'gateway' => 'midtrans',
            'status' => PaymentStatus::Pending,
            'amount' => $plan->price,
        ]);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        // Daftar & filter order di /admin/orders
        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['search' => 'ORD-MANUAL-001']))
            ->assertOk()
            ->assertSee('ORD-MANUAL-001')
            ->assertSee($tenant->name);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Aktivasi Manual');

        // Aktivasi manual pertama
        $this->actingAs($admin)
            ->post(route('admin.orders.activate', $order->id), [
                'notes' => 'Transfer bank diverifikasi',
            ])->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->subscription_id);

        $subscription = Subscription::withoutGlobalScopes()->findOrFail($order->subscription_id);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame($plan->id, $subscription->plan_id);

        $payment = Payment::withoutGlobalScopes()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(PaymentStatus::Settlement, $payment->status);

        // Aktivasi manual kedua (idempoten) -> tidak membuat langganan ganda
        $this->actingAs($admin)
            ->post(route('admin.orders.activate', $order->id))
            ->assertRedirect();

        $this->assertSame(1, Subscription::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());
    }

    public function test_customer_can_view_purchase_history_and_download_pdf_invoice_with_tenant_isolation(): void
    {
        ['user' => $ownerA, 'tenant' => $tenantA] = $this->createTenantWithUser();
        ['user' => $ownerB, 'tenant' => $tenantB] = $this->createTenantWithUser();

        $plan = Plan::where('slug', 'wo-pro')->firstOrFail();

        $orderA = Order::create([
            'tenant_id' => $tenantA->id,
            'plan_id' => $plan->id,
            'user_id' => $ownerA->id,
            'order_number' => 'ORD-INV-001',
            'amount' => $plan->price,
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
        ]);

        // Riwayat pembelian di /app/billing
        $this->actingAsTenant($ownerA, $tenantA)
            ->get(route('app.billing.index'))
            ->assertOk()
            ->assertSee('ORD-INV-001')
            ->assertSee('Invoice PDF');

        // Download invoice PDF
        $pdfResponse = $this->actingAsTenant($ownerA, $tenantA)
            ->get(route('app.billing.orders.invoice', $orderA));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // Isolasi tenant: Tenant B tidak boleh mengunduh invoice milik Tenant A
        $this->actingAsTenant($ownerB, $tenantB)
            ->get(route('app.billing.orders.invoice', $orderA))
            ->assertNotFound();
    }
}
