<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiProviderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAiProviderRequest;
use App\Http\Requests\Admin\UpdateAiProviderRequest;
use App\Models\AiProvider;
use App\Services\AiGatewayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AiProviderController extends Controller
{
    public function index(): View
    {
        $providers = AiProvider::query()
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $driverOptions = AiProvider::driverOptions();

        return view('admin.ai-providers.index', compact('providers', 'driverOptions'));
    }

    public function store(StoreAiProviderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);
        $isActive = (bool) ($data['is_active'] ?? true);

        if ($isDefault && ! $isActive) {
            $isActive = true;
        }

        DB::transaction(function () use ($data, $isDefault, $isActive): void {
            if ($isDefault || ! AiProvider::query()->where('is_default', true)->exists()) {
                AiProvider::query()->update(['is_default' => false]);
                $isDefault = true;
            }

            AiProvider::create([
                'name' => $data['name'],
                'driver' => $data['driver'],
                'model' => $data['model'],
                'base_url' => $data['base_url'] ?: null,
                'api_key' => $data['api_key'],
                'is_default' => $isDefault,
                'is_active' => $isActive,
                'timeout_seconds' => (int) ($data['timeout_seconds'] ?? 45),
                'settings' => [
                    'temperature' => isset($data['temperature']) ? (float) $data['temperature'] : 0.7,
                ],
            ]);
        });

        return redirect()
            ->route('admin.ai-providers.index')
            ->with('success', "Provider AI '{$data['name']}' berhasil ditambahkan.");
    }

    public function update(UpdateAiProviderRequest $request, AiProvider $aiProvider): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);
        $isActive = (bool) ($data['is_active'] ?? false);

        if ($isDefault && ! $isActive) {
            $isActive = true;
        }

        DB::transaction(function () use ($aiProvider, $data, $isDefault, $isActive): void {
            if ($isDefault) {
                AiProvider::query()->where('id', '!=', $aiProvider->id)->update(['is_default' => false]);
            }

            $payload = [
                'name' => $data['name'],
                'driver' => $data['driver'],
                'model' => $data['model'],
                'base_url' => $data['base_url'] ?: null,
                'is_default' => $isDefault,
                'is_active' => $isActive,
                'timeout_seconds' => (int) ($data['timeout_seconds'] ?? 45),
                'settings' => array_merge($aiProvider->settings ?? [], [
                    'temperature' => isset($data['temperature']) ? (float) $data['temperature'] : 0.7,
                ]),
            ];

            if (! empty($data['api_key'])) {
                $payload['api_key'] = $data['api_key'];
            }

            $aiProvider->update($payload);
        });

        return redirect()
            ->route('admin.ai-providers.index')
            ->with('success', "Provider AI '{$aiProvider->name}' berhasil diperbarui.");
    }

    public function setDefault(AiProvider $aiProvider): RedirectResponse
    {
        DB::transaction(function () use ($aiProvider): void {
            AiProvider::query()->update(['is_default' => false]);
            $aiProvider->update([
                'is_default' => true,
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('admin.ai-providers.index')
            ->with('success', "'{$aiProvider->name}' ditetapkan sebagai Provider AI default.");
    }

    public function test(AiProvider $aiProvider, AiGatewayService $gateway): RedirectResponse
    {
        try {
            $message = $gateway->testConnection($aiProvider);

            return redirect()
                ->route('admin.ai-providers.index')
                ->with('success', "Koneksi ke '{$aiProvider->name}' berhasil ({$message}).");
        } catch (AiProviderException|\Throwable $e) {
            return redirect()
                ->route('admin.ai-providers.index')
                ->with('error', "Gagal menguji '{$aiProvider->name}': {$e->getMessage()}");
        }
    }

    public function destroy(AiProvider $aiProvider): RedirectResponse
    {
        $name = $aiProvider->name;
        $wasDefault = $aiProvider->is_default;
        $aiProvider->delete();

        if ($wasDefault) {
            $next = AiProvider::query()->where('is_active', true)->orderBy('id')->first();
            $next?->update(['is_default' => true]);
        }

        return redirect()
            ->route('admin.ai-providers.index')
            ->with('success', "Provider AI '{$name}' berhasil dihapus.");
    }
}
