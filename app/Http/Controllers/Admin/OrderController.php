<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        // Admin platform melihat daftar order lintas tenant sehingga memakai withoutGlobalScopes()
        $query = Order::withoutGlobalScopes()
            ->with(['tenant', 'plan', 'user', 'payments'])
            ->latest();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('tenant', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(20)->withQueryString();
        $statusOptions = collect(OrderStatus::cases())
            ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])
            ->all();

        return view('admin.orders.index', compact('orders', 'statusOptions'));
    }

    public function show(int $orderId): View
    {
        // Admin platform melihat detail order lintas tenant sehingga memakai withoutGlobalScopes()
        $order = Order::withoutGlobalScopes()
            ->with(['tenant', 'plan', 'user', 'subscription', 'payments'])
            ->findOrFail($orderId);

        return view('admin.orders.show', compact('order'));
    }

    public function activate(Request $request, int $orderId, BillingService $billingService): RedirectResponse
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Admin platform mengaktivasi order lintas tenant sehingga memakai withoutGlobalScopes()
        $order = Order::withoutGlobalScopes()->findOrFail($orderId);

        try {
            $billingService->activateManual($order, $request->input('notes'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order {$order->order_number} berhasil diaktifkan secara manual.");
    }

    public function refund(Request $request, int $orderId, BillingService $billingService): RedirectResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        // Admin platform mengelola order lintas tenant sehingga memakai withoutGlobalScopes()
        $order = Order::withoutGlobalScopes()->findOrFail($orderId);

        try {
            $billingService->refundManual($order, $request->input('reason'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order {$order->order_number} berhasil di-refund dan langganan terkait dibatalkan.");
    }
}
