<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\CourierApiLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function index(): View
    {
        return view('admin.couriers.index', [
            'couriers' => Courier::query()->withCount('shipments')->orderBy('id')->get(),
            'recentLogs' => CourierApiLog::query()->with(['courier', 'order:id,order_number'])->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function update(Request $request, Courier $courier): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'sandbox_mode' => ['nullable', 'boolean'],
            'inside_dhaka_fee' => ['required', 'numeric', 'min:0'],
            'outside_dhaka_fee' => ['required', 'numeric', 'min:0'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'api_secret' => ['nullable', 'string', 'max:255'],
            'access_token' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = $courier->settings_json ?? [];
        foreach (['api_key', 'api_secret', 'access_token'] as $field) {
            if (! empty($validated[$field])) {
                $settings[$field] = trim((string) $validated[$field]);
            }
        }

        $isConfigured = $courier->code === 'manual' || ! empty($settings['api_key']);

        $courier->update([
            'is_active' => $request->boolean('is_active'),
            'sandbox_mode' => $request->boolean('sandbox_mode', true),
            'is_configured' => $isConfigured,
            'inside_dhaka_fee' => $validated['inside_dhaka_fee'],
            'outside_dhaka_fee' => $validated['outside_dhaka_fee'],
            'settings_json' => $settings,
        ]);

        return back()->with('status', "{$courier->name} configuration updated.");
    }
}
