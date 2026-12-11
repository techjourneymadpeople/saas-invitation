<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Models\Order;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withCount(['subscriptions', 'orders'])
            ->orderBy('price')
            ->orderBy('id')
            ->get();

        return view('admin.plans.index', compact('plans'));
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Plan::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'price' => (int) $data['price'],
            'duration_days' => (int) $data['duration_days'],
            'limits' => [
                'max_events' => (int) $data['max_events'],
                'max_guests_per_event' => (int) $data['max_guests_per_event'],
                'max_media_mb' => (int) $data['max_media_mb'],
                'retention_days' => (int) $data['retention_days'],
                'premium_templates' => (bool) ($data['premium_templates'] ?? false),
            ],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', "Paket '{$data['name']}' berhasil ditambahkan.");
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.edit', compact('plan'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $data = $request->validated();

        $plan->update([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'price' => (int) $data['price'],
            'duration_days' => (int) $data['duration_days'],
            'limits' => [
                'max_events' => (int) $data['max_events'],
                'max_guests_per_event' => (int) $data['max_guests_per_event'],
                'max_media_mb' => (int) $data['max_media_mb'],
                'retention_days' => (int) $data['retention_days'],
                'premium_templates' => (bool) ($data['premium_templates'] ?? false),
            ],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('success', "Paket '{$plan->name}' berhasil diperbarui.");
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $hasOrders = Order::withoutGlobalScopes()->where('plan_id', $plan->id)->exists();
        if ($plan->subscriptions()->withoutGlobalScopes()->exists() || $hasOrders) {
            return back()->with('error', 'Paket yang sudah memiliki langganan atau order tidak dapat dihapus. Nonaktifkan saja.');
        }

        $name = $plan->name;
        $plan->delete();

        return redirect()
            ->route('admin.plans.index')
            ->with('success', "Paket '{$name}' berhasil dihapus.");
    }
}
