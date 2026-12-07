<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\FraudDetectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin COD Fraud Detection: real multi-courier Fraud API checks (BD Courier / FraudBD), store order history, and risk queue.
 */
class FraudController extends Controller
{
    public function __construct(public FraudDetectionService $fraudService) {}

    public function index(Request $request): View
    {
        $query = Order::with('items')->latest();
        $filter = (string) $request->input('filter', 'flagged');

        if ($filter === 'flagged') {
            $query->where('fraud_status', 'flagged');
        } elseif ($filter === 'high') {
            $query->where('risk_level', 'high');
        } elseif ($filter === 'blocked') {
            $query->where('fraud_status', 'blocked');
        } elseif ($filter === 'verified') {
            $query->where('fraud_status', 'verified');
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        $phoneHistories = [];
        foreach ($orders as $order) {
            $phoneHistories[$order->id] = $this->fraudService->customerPhoneStats((string) $order->customer_phone, $order->id);
        }

        $stats = [
            'flagged' => Order::where('fraud_status', 'flagged')->count(),
            'high_risk' => Order::where('risk_level', 'high')->count(),
            'blocked' => Order::where('fraud_status', 'blocked')->count(),
            'verified' => Order::where('fraud_status', 'verified')->count(),
        ];

        $settings = StoreSetting::allSettings();

        return view('admin.fraud.index', compact('orders', 'phoneHistories', 'stats', 'settings', 'filter'));
    }

    public function lookupPhone(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).',
        ]);

        $localStats = $this->fraudService->customerPhoneStats($validated['phone']);
        $externalReport = $this->fraudService->queryExternalCourierApi($validated['phone']);

        return back()->with('fraud_lookup', [
            'phone' => $validated['phone'],
            'local' => $localStats,
            'external' => $externalReport,
        ]);
    }

    public function externalCheck(Order $order): RedirectResponse
    {
        $result = $this->fraudService->assessOrder($order, preserveReviewed: true, forceExternal: true);
        $ext = $result['external'];

        if (is_array($ext) && ! ($ext['ok'] ?? false)) {
            return back()->with('error', $ext['error'] ?? 'External courier fraud API check failed.');
        }

        $ratio = $ext['success_ratio'] ?? 100;
        $total = $ext['total_parcels'] ?? 0;

        return back()->with('success', "Live Courier Fraud API synced for {$order->order_number}: {$total} parcel(s) across networks ({$ratio}% delivery success).");
    }

    public function rescan(): RedirectResponse
    {
        $orders = Order::whereIn('order_status', ['pending', 'confirmed', 'processing'])->get();
        $flagged = 0;

        foreach ($orders as $order) {
            $res = $this->fraudService->assessOrder($order, preserveReviewed: true, forceExternal: false);
            if ($res['status'] === 'flagged') {
                $flagged++;
            }
        }

        return back()->with('success', "Re-scanned {$orders->count()} active order(s); {$flagged} flagged for review.");
    }

    public function review(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verified,blocked'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $updates = [
            'fraud_status' => $validated['decision'],
        ];

        if ($validated['decision'] === 'blocked') {
            $updates['order_status'] = 'cancelled';
        }
        if (! empty($validated['admin_notes'])) {
            $updates['admin_notes'] = trim(($order->admin_notes ? $order->admin_notes."\n" : '').'[Fraud Review] '.$validated['admin_notes']);
        }

        $order->update($updates);

        $label = $validated['decision'] === 'verified' ? 'cleared & verified to process' : 'blocked & cancelled';

        return back()->with('success', "Order {$order->order_number} {$label}.");
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fraud_high_cod_threshold' => ['required', 'numeric', 'min:500', 'max:100000'],
            'fraud_repeat_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'fraud_api_provider' => ['required', 'in:bdcourier,fraudbd,custom'],
            'fraud_api_url' => ['nullable', 'url', 'max:255'],
            'fraud_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $defaultUrl = match ($validated['fraud_api_provider']) {
            'fraudbd' => 'https://fraudbd.com/api/check-courier-info',
            default => 'https://bdcourier.com/api/courier-check',
        };

        StoreSetting::setMany([
            'fraud_high_cod_threshold' => (string) $validated['fraud_high_cod_threshold'],
            'fraud_repeat_hours' => (string) $validated['fraud_repeat_hours'],
            'fraud_auto_hold_high_risk' => $request->boolean('fraud_auto_hold_high_risk') ? '1' : '0',
            'fraud_api_provider' => $validated['fraud_api_provider'],
            'fraud_api_url' => trim((string) ($validated['fraud_api_url'] ?? '')) ?: $defaultUrl,
            'fraud_api_key' => trim((string) ($validated['fraud_api_key'] ?? '')),
            'fraud_api_auto_check' => $request->boolean('fraud_api_auto_check') ? '1' : '0',
        ]);

        return back()->with('success', 'COD fraud thresholds & external courier API settings updated.');
    }
}
