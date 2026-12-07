<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\StoreSetting;
use App\Services\WebhookService;
use App\Support\BangladeshData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Payments & Transactions: MFS TrxID/screenshot verification, partial advance payments, COD reconciliation, and refunds.
 */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $ordersQuery = Order::with('transactions')->latest();

        if ($request->filled('method')) {
            $ordersQuery->where('payment_method', (string) $request->input('method'));
        }

        $filter = (string) $request->input('filter', '');
        if ($filter === 'pending_verification') {
            $ordersQuery->where('payment_status', 'pending_verification');
        } elseif ($filter === 'cod_unreconciled') {
            $ordersQuery->where('due_amount', '>', 0)->where('cod_reconciled', false)->where('order_status', '!=', 'cancelled');
        } elseif ($filter === 'partial') {
            $ordersQuery->where('payment_status', 'partially_paid');
        } elseif ($filter === 'refunded') {
            $ordersQuery->where('refunded_amount', '>', 0);
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $ordersQuery->where(function ($sub) use ($term): void {
                $sub->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('payment_trx_id', 'like', "%{$term}%")
                    ->orWhere('cod_settlement_ref', 'like', "%{$term}%");
            });
        }

        $orders = $ordersQuery->paginate(15, ['*'], 'orders_page')->withQueryString();
        $transactions = PaymentTransaction::with('verifier')->latest()->paginate(20, ['*'], 'tx_page')->withQueryString();

        $stats = [
            'total_collected' => (float) Order::where('order_status', '!=', 'cancelled')->sum('paid_amount'),
            'pending_verification' => Order::where('payment_status', 'pending_verification')->count(),
            'cod_due_unreconciled' => (float) Order::where('due_amount', '>', 0)->where('cod_reconciled', false)->where('order_status', '!=', 'cancelled')->sum('due_amount'),
            'total_refunded' => (float) Order::sum('refunded_amount'),
        ];

        $paymentMethods = BangladeshData::paymentMethods();
        $settings = StoreSetting::allSettings();

        return view('admin.payments.index', compact(
            'orders',
            'transactions',
            'stats',
            'paymentMethods',
            'settings'
        ));
    }

    public function updateGateways(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bkash_merchant' => ['required', 'string', 'max:30'],
            'nagad_merchant' => ['required', 'string', 'max:30'],
            'rocket_merchant' => ['required', 'string', 'max:30'],
            'upay_merchant' => ['required', 'string', 'max:30'],
            'sslcommerz_store_id' => ['nullable', 'string', 'max:120'],
            'sslcommerz_store_passwd' => ['nullable', 'string', 'max:120'],
            'bkash_app_key' => ['nullable', 'string', 'max:150'],
            'bkash_app_secret' => ['nullable', 'string', 'max:150'],
            'bkash_username' => ['nullable', 'string', 'max:120'],
            'bkash_password' => ['nullable', 'string', 'max:120'],
        ]);

        StoreSetting::setMany([
            'bkash_merchant' => $validated['bkash_merchant'],
            'nagad_merchant' => $validated['nagad_merchant'],
            'rocket_merchant' => $validated['rocket_merchant'],
            'upay_merchant' => $validated['upay_merchant'],
            'sslcommerz_enabled' => $request->boolean('sslcommerz_enabled') ? '1' : '0',
            'sslcommerz_live' => $request->boolean('sslcommerz_live') ? '1' : '0',
            'sslcommerz_store_id' => trim((string) ($validated['sslcommerz_store_id'] ?? '')),
            'sslcommerz_store_passwd' => trim((string) ($validated['sslcommerz_store_passwd'] ?? '')),
            'bkash_api_enabled' => $request->boolean('bkash_api_enabled') ? '1' : '0',
            'bkash_live' => $request->boolean('bkash_live') ? '1' : '0',
            'bkash_app_key' => trim((string) ($validated['bkash_app_key'] ?? '')),
            'bkash_app_secret' => trim((string) ($validated['bkash_app_secret'] ?? '')),
            'bkash_username' => trim((string) ($validated['bkash_username'] ?? '')),
            'bkash_password' => trim((string) ($validated['bkash_password'] ?? '')),
        ]);

        return back()->with('success', 'MFS merchant wallets & live payment gateway API settings saved.');
    }

    public function verify(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'verified_amount' => ['nullable', 'numeric', 'min:0'],
            'trx_id' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $trxId = trim((string) ($validated['trx_id'] ?? $locked->payment_trx_id ?? ''));

            if ($validated['decision'] === 'approve') {
                $pendingTx = PaymentTransaction::where('order_id', $locked->id)
                    ->where('status', 'pending')
                    ->latest()
                    ->first();

                $amount = isset($validated['verified_amount'])
                    ? min((float) $locked->total, (float) $validated['verified_amount'])
                    : ($pendingTx ? (float) $pendingTx->amount : (float) $locked->total);

                $nextPaid = min((float) $locked->total, (float) $locked->paid_amount + $amount);
                // Avoid double-counting when the whole order total was awaiting initial verification
                if ((float) $locked->paid_amount === 0.0) {
                    $nextPaid = min((float) $locked->total, $amount);
                }
                $nextDue = max(0.0, round((float) $locked->total - $nextPaid, 2));
                $nextStatus = $nextDue <= 0.01 ? 'paid' : 'partially_paid';

                $locked->update([
                    'payment_trx_id' => $trxId !== '' ? $trxId : $locked->payment_trx_id,
                    'paid_amount' => $nextPaid,
                    'due_amount' => $nextDue,
                    'payment_status' => $nextStatus,
                ]);

                if ($pendingTx) {
                    $pendingTx->update([
                        'trx_id' => $trxId !== '' ? $trxId : $pendingTx->trx_id,
                        'amount' => $amount,
                        'status' => 'verified',
                        'notes' => $validated['notes'] ?? 'Verified by staff',
                        'verified_by' => Auth::id(),
                        'verified_at' => now(),
                    ]);
                } else {
                    PaymentTransaction::create([
                        'order_id' => $locked->id,
                        'order_number' => $locked->order_number,
                        'method' => $locked->payment_method,
                        'type' => $nextDue > 0 ? 'advance' : 'payment',
                        'amount' => $amount,
                        'trx_id' => $trxId !== '' ? $trxId : null,
                        'screenshot_path' => $locked->payment_screenshot,
                        'status' => 'verified',
                        'notes' => $validated['notes'] ?? 'Manual TrxID verified',
                        'verified_by' => Auth::id(),
                        'verified_at' => now(),
                    ]);
                }
            } else {
                PaymentTransaction::where('order_id', $locked->id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'rejected',
                        'notes' => $validated['notes'] ?? 'TrxID/screenshot rejected by admin',
                        'verified_by' => Auth::id(),
                        'verified_at' => now(),
                    ]);

                $locked->update([
                    'payment_status' => 'unpaid',
                ]);
            }
        });

        $verb = $validated['decision'] === 'approve' ? 'verified & approved' : 'rejected';

        if ($validated['decision'] === 'approve') {
            app(WebhookService::class)->dispatch('payment.verified', [
                'order_number' => $order->order_number,
                'trx_id' => $validated['trx_id'] ?? $order->payment_trx_id,
            ]);
        }

        return back()->with('success', "Payment for {$order->order_number} {$verb}.");
    }

    public function recordPayment(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'method' => ['required', Rule::in(array_keys(BangladeshData::PAYMENT_METHODS))],
            'type' => ['required', 'in:advance,payment'],
            'amount' => ['required', 'numeric', 'min:1', 'max:500000'],
            'trx_id' => ['nullable', 'string', 'max:100'],
            'screenshot_file' => ['nullable', 'image', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $screenshotPath = $order->payment_screenshot;
        if ($request->hasFile('screenshot_file')) {
            $stored = $request->file('screenshot_file')->store('payments', 'public');
            $screenshotPath = '/storage/'.$stored;
        }

        DB::transaction(function () use ($order, $validated, $screenshotPath): void {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $amount = round((float) $validated['amount'], 2);
            $nextPaid = min((float) $locked->total, round((float) $locked->paid_amount + $amount, 2));
            $nextDue = max(0.0, round((float) $locked->total - $nextPaid, 2));

            $locked->update([
                'paid_amount' => $nextPaid,
                'due_amount' => $nextDue,
                'payment_status' => $nextDue <= 0.01 ? 'paid' : 'partially_paid',
                'payment_trx_id' => ($validated['trx_id'] ?? null) ?: $locked->payment_trx_id,
                'payment_screenshot' => $screenshotPath,
            ]);

            PaymentTransaction::create([
                'order_id' => $locked->id,
                'order_number' => $locked->order_number,
                'method' => $validated['method'],
                'type' => $validated['type'],
                'amount' => $amount,
                'trx_id' => $validated['trx_id'] ?? null,
                'screenshot_path' => $screenshotPath,
                'status' => 'verified',
                'notes' => $validated['notes'] ?? ($validated['type'] === 'advance' ? 'Partial advance payment' : 'Payment recorded by staff'),
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);
        });

        return back()->with('success', "Recorded payment for {$order->order_number}.");
    }

    public function reconcileCod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'settlement_ref' => ['nullable', 'string', 'max:120'],
        ]);

        $ids = array_map('intval', $validated['order_ids']);
        $ref = trim((string) ($validated['settlement_ref'] ?? '')) ?: 'COD-'.now()->format('Ymd-His');
        $count = 0;

        DB::transaction(function () use ($ids, $ref, &$count): void {
            $orders = Order::whereIn('id', $ids)->lockForUpdate()->get();
            foreach ($orders as $order) {
                $collectAmount = max(0.0, (float) ($order->due_amount > 0 ? $order->due_amount : ((float) $order->total - (float) $order->paid_amount)));
                if ($collectAmount <= 0 && $order->cod_reconciled) {
                    continue;
                }

                $order->update([
                    'paid_amount' => (float) $order->total,
                    'due_amount' => 0,
                    'payment_status' => 'paid',
                    'cod_reconciled' => true,
                    'cod_collected_amount' => $collectAmount,
                    'cod_reconciled_at' => now(),
                    'cod_settlement_ref' => $ref,
                ]);

                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'method' => 'cod',
                    'type' => 'cod_settlement',
                    'amount' => $collectAmount,
                    'trx_id' => $ref,
                    'status' => 'completed',
                    'notes' => 'Courier COD cash settled ('.($order->courier_name ?: 'Direct').')',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                ]);

                $count++;
            }
        });

        return back()->with('success', "Reconciled COD cash for {$count} order(s) (Ref: {$ref}).");
    }

    public function refund(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:500000'],
            'method' => ['required', Rule::in(array_keys(BangladeshData::PAYMENT_METHODS))],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $refundAmt = min((float) $locked->total, round((float) $validated['amount'], 2));
            $totalRefunded = min((float) $locked->total, round((float) $locked->refunded_amount + $refundAmt, 2));
            $netPaid = max(0.0, round((float) $locked->paid_amount - $refundAmt, 2));

            $nextStatus = $totalRefunded >= (float) $locked->paid_amount && $netPaid <= 0
                ? 'refunded'
                : ($netPaid > 0 ? 'partially_paid' : $locked->payment_status);

            $locked->update([
                'paid_amount' => $netPaid,
                'refunded_amount' => $totalRefunded,
                'payment_status' => $nextStatus,
            ]);

            PaymentTransaction::create([
                'order_id' => $locked->id,
                'order_number' => $locked->order_number,
                'method' => $validated['method'],
                'type' => 'refund',
                'amount' => -$refundAmt,
                'status' => 'completed',
                'notes' => $validated['reason'] ?? 'Refund / payment reversal by admin',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);
        });

        return back()->with('success', 'Processed refund reversal of '.BangladeshData::formatBdt($validated['amount'])." for {$order->order_number}.");
    }
}
