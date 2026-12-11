<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\CheckoutPlanRequest;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\BillingService;
use App\Services\MidtransService;
use App\Services\QuotaService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(QuotaService $quotaService): View
    {
        abort_unless(auth()->user()?->can('billing-access'), 403);

        $plans = Plan::active()->orderBy('price')->get();
        $activePlan = $quotaService->resolveActivePlan();
        $activeSubscription = Subscription::active()->with('plan')->latest('id')->first();
        $orders = Order::with(['plan', 'subscription'])->latest()->paginate(15);

        return view('app.billing.index', compact(
            'plans',
            'activePlan',
            'activeSubscription',
            'orders',
        ));
    }

    public function checkout(
        CheckoutPlanRequest $request,
        BillingService $billingService,
        TenantContext $tenantContext,
    ): RedirectResponse {
        $tenant = $tenantContext->get();
        if (! $tenant) {
            abort(403);
        }

        $plan = Plan::active()->findOrFail($request->integer('plan_id'));

        try {
            $order = $billingService->createOrderForPlan(
                $tenant,
                $plan,
                $request->user(),
                $request->validated('promo_code'),
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage())->withErrors(['promo_code' => $e->getMessage()]);
        }

        return redirect()
            ->route('app.billing.orders.show', $order)
            ->with('success', 'Order berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    public function showOrder(Order $order, MidtransService $midtrans): View
    {
        Gate::authorize('view', $order);

        $order->load(['plan', 'subscription', 'payments']);

        return view('app.billing.show', [
            'order' => $order,
            'snapScriptUrl' => $midtrans->snapScriptUrl(),
            'clientKey' => (string) config('services.midtrans.client_key'),
        ]);
    }

    public function invoice(Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load(['tenant', 'plan', 'user', 'payments']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
        ]);

        return $pdf->download("invoice-{$order->order_number}.pdf");
    }
}
