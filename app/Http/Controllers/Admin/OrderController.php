<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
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
