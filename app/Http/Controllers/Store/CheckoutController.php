<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Services\CartService;
use App\Services\FraudDetectionService;
use App\Services\PaymentGatewayService;
use App\Services\WebhookService;
use App\Support\BangladeshData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Bangladesh checkout, abandoned-lead auto-capture, order placement, confirmation invoice, and live tracking controller.
 */
class CheckoutController extends Controller
{
    public function __construct(
        public CartService $cart,
        public FraudDetectionService $fraudService,
        public WebhookService $webhooks,
        public PaymentGatewayService $paymentGateway,
    ) {}

    public function index(): View|RedirectResponse
    {
        $summary = $this->cart->summary();

        if ($summary['items']->isEmpty()) {
            return redirect()->route('shop')->with('error', 'Your cart is empty. Add items before checkout.');
        }

        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();
        $deliveryZones = BangladeshData::deliveryZones();
        $paymentMethods = BangladeshData::paymentMethods();
        if (! $this->paymentGateway->isSslCommerzConfigured()) {
            unset($paymentMethods['card']);
        }
        $user = Auth::user();

        return view('store.checkout', compact('summary', 'districts', 'districtThanas', 'deliveryZones', 'paymentMethods', 'user'));
    }

    /**
     * Auto-capture or update a checkout visitor as a Lost Customer lead once an 11-digit BD mobile is typed.
     */
    public function captureLead(Request $request): JsonResponse
    {
        $phone = LostCustomer::normalizeBdPhone($request->input('customer_phone'));

        if (! $phone) {
            return response()->json(['ok' => false, 'message' => 'Awaiting 11-digit BD mobile number.'], 422);
        }

        $zone = (string) $request->input('delivery_zone', 'inside_dhaka');
        if (! array_key_exists($zone, BangladeshData::DELIVERY_ZONES)) {
            $zone = 'inside_dhaka';
        }

        $summary = $this->cart->summary($zone);
        $cartItems = $summary['items']->map(fn (array $row): array => [
            'product_id' => $row['product']->id,
            'name' => $row['product']->name,
            'variant' => $row['variant'] ?? null,
            'custom_note' => $row['custom_note'] ?? null,
            'quantity' => $row['quantity'],
            'unit_price' => $row['unit_price'],
            'line_total' => $row['line_total'],
        ])->values()->all();
        $cartTotal = $summary['total'];

        if ($cartItems === [] && is_array($request->input('items'))) {
            $lpItems = [];
            $lpSubtotal = 0.0;
            $products = Product::active()->whereIn('id', array_map('intval', array_keys($request->input('items'))))->get()->keyBy('id');
            foreach ($request->input('items') as $pid => $qty) {
                $prod = $products->get((int) $pid);
                $q = (int) $qty;
                if ($prod && $q > 0) {
                    $line = round((float) $prod->price * $q, 2);
                    $lpSubtotal += $line;
                    $lpItems[] = [
                        'product_id' => $prod->id,
                        'name' => $prod->name,
                        'quantity' => $q,
                        'unit_price' => (float) $prod->price,
                        'line_total' => $line,
                    ];
                }
            }
            if ($lpItems !== []) {
                $cartItems = $lpItems;
                $cartTotal = round($lpSubtotal + BangladeshData::calculateShipping($zone, $lpSubtotal), 2);
            }
        }

        $sessionId = $request->session()->getId();

        $lead = LostCustomer::updateOrCreate(
            ['customer_phone' => $phone],
            [
                'session_id' => $sessionId,
                'customer_name' => $request->filled('customer_name') ? mb_substr(trim((string) $request->input('customer_name')), 0, 120) : null,
                'customer_email' => $request->filled('customer_email') ? mb_substr(trim((string) $request->input('customer_email')), 0, 150) : null,
                'district' => $request->filled('district') ? mb_substr(trim((string) $request->input('district')), 0, 60) : null,
                'area' => $request->filled('area') ? mb_substr(trim((string) $request->input('area')), 0, 100) : null,
                'shipping_address' => $request->filled('shipping_address') ? mb_substr(trim((string) $request->input('shipping_address')), 0, 500) : null,
                'delivery_zone' => $zone,
                'payment_method' => $request->filled('payment_method') ? mb_substr(trim((string) $request->input('payment_method')), 0, 30) : null,
                'cart_items' => $cartItems,
                'cart_total' => $cartTotal,
                'ip_address' => $request->ip(),
                'last_activity_at' => now(),
            ]
        );

        return response()->json(['ok' => true, 'lead_id' => $lead->id]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'district' => ['required', Rule::in($allDistricts)],
            'area' => ['required', 'string', 'max:100', Rule::in(BangladeshData::thanasForDistrict($request->input('district')))],
            'shipping_address' => ['required', 'string', 'min:8', 'max:500'],
            'delivery_zone' => ['required', Rule::in(array_keys(BangladeshData::DELIVERY_ZONES))],
            'payment_method' => ['required', Rule::in(array_keys(BangladeshData::PAYMENT_METHODS))],
            'payment_trx_id' => [
                Rule::requiredIf(function () use ($request): bool {
                    $method = (string) $request->input('payment_method');
                    if ($method === 'bkash' && $this->paymentGateway->isBkashApiConfigured()) {
                        return false;
                    }

                    return in_array($method, ['bkash', 'nagad', 'rocket', 'upay'], true);
                }),
                'nullable',
                'string',
                'min:5',
                'max:80',
            ],
            'payment_screenshot' => ['nullable', 'image', 'max:2048'],
            'cod_advance_enabled' => ['nullable', 'boolean'],
            'advance_amount' => ['nullable', 'numeric', 'min:50', 'max:500000'],
            'advance_trx_id' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
            'district.required' => 'Please select your Delivery District.',
            'area.required' => 'Please select your Thana / Area before confirming your order.',
            'area.in' => 'Please select a valid Thana / Area for the chosen District.',
            'payment_trx_id.required' => 'Please enter your bKash/Nagad/Rocket/Upay Transaction ID (TrxID).',
        ]);

        $summary = $this->cart->summary($validated['delivery_zone']);
        if ($summary['items']->isEmpty()) {
            return redirect()->route('shop')->with('error', 'Your cart is empty.');
        }

        if ($validated['payment_method'] === 'card' && ! $this->paymentGateway->isSslCommerzConfigured()) {
            throw ValidationException::withMessages([
                'payment_method' => 'SSLCommerz online card gateway is not configured with live merchant credentials. Please choose Cash on Delivery or MFS.',
            ]);
        }

        $screenshotPath = null;
        if ($request->hasFile('payment_screenshot')) {
            $stored = $request->file('payment_screenshot')->store('payments', 'public');
            $screenshotPath = '/storage/'.$stored;
        }

        $resolvedDivision = BangladeshData::divisionForDistrict($validated['district']);

        $order = DB::transaction(function () use ($request, $validated, $summary, $resolvedDivision, $screenshotPath): Order {
            $orderNumber = 'DB-'.now()->format('Y').'-'.str_pad((string) (Order::max('id') + 1001), 4, '0', STR_PAD_LEFT);

            $isWallet = in_array($validated['payment_method'], ['bkash', 'nagad', 'rocket', 'upay'], true);
            $hasCodAdvance = $validated['payment_method'] === 'cod'
                && $request->boolean('cod_advance_enabled')
                && ! empty($validated['advance_amount'])
                && (float) $validated['advance_amount'] > 0;

            $paymentStatus = match (true) {
                $validated['payment_method'] === 'card', $isWallet, $hasCodAdvance => 'pending_verification',
                default => 'unpaid',
            };

            $paidAmount = 0.0;
            $dueAmount = round((float) $summary['total'], 2);
            $trxId = $validated['payment_trx_id'] ?? ($hasCodAdvance ? ($validated['advance_trx_id'] ?? null) : null);

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => Auth::id(),
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'division' => $resolvedDivision,
                'district' => $validated['district'],
                'area' => $validated['area'] ?? null,
                'shipping_address' => $validated['shipping_address'],
                'delivery_zone' => $validated['delivery_zone'],
                'payment_method' => $validated['payment_method'],
                'payment_trx_id' => $trxId,
                'payment_screenshot' => $screenshotPath,
                'payment_status' => $paymentStatus,
                'order_status' => 'pending',
                'subtotal' => $summary['subtotal'],
                'discount_amount' => $summary['discount'],
                'vat_amount' => $summary['vat_amount'] ?? 0,
                'vat_rate' => $summary['vat_rate'] ?? 0,
                'shipping_cost' => $summary['shipping'],
                'total' => $summary['total'],
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'coupon_code' => $summary['coupon_code'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['payment_method'] === 'card') {
                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'method' => 'card',
                    'type' => 'payment',
                    'amount' => (float) $summary['total'],
                    'status' => 'pending',
                    'notes' => 'Awaiting live SSLCommerz gateway validation',
                ]);
            } elseif ($isWallet) {
                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'method' => $validated['payment_method'],
                    'type' => 'payment',
                    'amount' => (float) $summary['total'],
                    'trx_id' => $trxId,
                    'screenshot_path' => $screenshotPath,
                    'status' => 'pending',
                    'notes' => 'Awaiting staff TrxID/screenshot verification',
                ]);
            } elseif ($hasCodAdvance) {
                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'method' => 'bkash',
                    'type' => 'advance',
                    'amount' => min((float) $summary['total'], round((float) $validated['advance_amount'], 2)),
                    'trx_id' => $trxId,
                    'screenshot_path' => $screenshotPath,
                    'status' => 'pending',
                    'notes' => 'Partial advance submitted on COD order; balance due on delivery',
                ]);
            }

            foreach ($summary['items'] as $row) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail($row['product']->id);
                if ($product->stock < 1 || $product->stock < $row['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => "Sorry, {$product->name} has only {$product->stock} item(s) left in stock.",
                    ]);
                }

                $qty = $row['quantity'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->image,
                    'variant' => $row['variant'] ?? null,
                    'custom_note' => $row['custom_note'] ?? null,
                    'unit_price' => $row['unit_price'],
                    'quantity' => $qty,
                    'line_total' => round($row['unit_price'] * $qty, 2),
                ]);

                $product->decrement('stock', $qty);
            }

            if ($summary['coupon_code']) {
                $coupon = Coupon::where('code', $summary['coupon_code'])->lockForUpdate()->first();
                if (! $coupon || ! $coupon->isValidForSubtotal($summary['subtotal'])) {
                    throw ValidationException::withMessages([
                        'coupon' => 'This promo code is no longer valid or has reached its limit.',
                    ]);
                }
                $coupon->increment('used_count');
            }

            return $order;
        });

        $assessment = $this->fraudService->assessOrder($order, preserveReviewed: false);

        $this->webhooks->dispatch('order.created', [
            'order_number' => $order->order_number,
            'total' => (float) $order->total,
            'payment_method' => $order->payment_method,
            'district' => $order->district,
            'risk_level' => $assessment['level'],
        ]);

        if ($assessment['status'] === 'flagged') {
            $this->webhooks->dispatch('fraud.flagged', [
                'order_number' => $order->order_number,
                'phone' => $order->customer_phone,
                'risk_score' => $assessment['score'],
                'flags' => $assessment['flags'],
            ]);
        }

        $normalizedPhone = LostCustomer::normalizeBdPhone($validated['customer_phone']);
        $sessionId = $request->session()->getId();

        LostCustomer::where(function ($q) use ($normalizedPhone, $sessionId): void {
            if ($normalizedPhone) {
                $q->where('customer_phone', $normalizedPhone);
            }
            if ($sessionId !== '') {
                $q->orWhere('session_id', $sessionId);
            }
        })->delete();

        $this->cart->clear();

        $recent = (array) $request->session()->get('recent_orders', []);
        $recent[] = $order->order_number;
        $request->session()->put('recent_orders', array_slice(array_unique($recent), -10));

        if ($validated['payment_method'] === 'card') {
            try {
                $session = $this->paymentGateway->initiateSslCommerz($order);

                return redirect()->away($session['gateway_url']);
            } catch (Throwable $e) {
                return redirect()->to(URL::temporarySignedRoute('order.success', now()->addHours(24), [
                    'orderNumber' => $order->order_number,
                ]))->with('error', 'Order placed, but SSLCommerz redirect failed: '.$e->getMessage());
            }
        }

        if ($validated['payment_method'] === 'bkash' && empty($validated['payment_trx_id']) && $this->paymentGateway->isBkashApiConfigured()) {
            try {
                $bk = $this->paymentGateway->initiateBkashCheckout($order);

                return redirect()->away($bk['bkash_url']);
            } catch (Throwable $e) {
                return redirect()->to(URL::temporarySignedRoute('order.success', now()->addHours(24), [
                    'orderNumber' => $order->order_number,
                ]))->with('error', 'Order placed, but bKash gateway redirect failed: '.$e->getMessage());
            }
        }

        return redirect()->to(URL::temporarySignedRoute('order.success', now()->addHours(24), [
            'orderNumber' => $order->order_number,
        ]));
    }

    public function sslcommerzSuccess(Request $request): RedirectResponse
    {
        $tranId = (string) $request->input('tran_id', '');
        $valId = (string) $request->input('val_id', '');
        $order = Order::where('order_number', $tranId)->firstOrFail();

        $validated = $valId !== '' ? $this->paymentGateway->validateSslCommerz($valId) : null;
        if (! $validated || round((float) ($validated['amount'] ?? 0), 2) < round((float) $order->total, 2)) {
            return redirect()->route('order.track', ['order_number' => $order->order_number])
                ->with('error', 'SSLCommerz server validation failed. Staff will verify manually.');
        }

        $trx = (string) ($validated['bank_tran_id'] ?? $valId);
        $order->update([
            'payment_status' => 'paid',
            'paid_amount' => (float) $order->total,
            'due_amount' => 0,
            'payment_trx_id' => $trx,
        ]);

        PaymentTransaction::where('order_id', $order->id)->where('status', 'pending')->update([
            'trx_id' => $trx,
            'status' => 'completed',
            'notes' => 'Validated via SSLCommerz API',
            'verified_at' => now(),
        ]);

        return redirect()->to(URL::temporarySignedRoute('order.success', now()->addHours(24), [
            'orderNumber' => $order->order_number,
        ]))->with('success', 'SSLCommerz payment verified!');
    }

    public function sslcommerzFail(Request $request): RedirectResponse
    {
        $order = Order::where('order_number', (string) $request->input('tran_id', ''))->first();
        if ($order) {
            return redirect()->route('order.track', ['order_number' => $order->order_number])
                ->with('error', 'Payment was cancelled or failed at SSLCommerz. You may pay via bKash/Nagad or COD.');
        }

        return redirect()->route('shop')->with('error', 'SSLCommerz payment did not complete.');
    }

    public function bkashCallback(Request $request): RedirectResponse
    {
        $paymentId = (string) $request->query('paymentID', '');
        $status = (string) $request->query('status', '');
        $order = Order::where('gateway_session_id', $paymentId)->firstOrFail();

        if ($status !== 'success') {
            return redirect()->route('order.track', ['order_number' => $order->order_number])
                ->with('error', 'bKash payment was '.$status.'.');
        }

        $executed = $this->paymentGateway->executeBkashPayment($paymentId);
        if (! $executed) {
            return redirect()->route('order.track', ['order_number' => $order->order_number])
                ->with('error', 'bKash payment execution could not be confirmed.');
        }

        $trx = (string) ($executed['trxID'] ?? $paymentId);
        $order->update([
            'payment_status' => 'paid',
            'paid_amount' => (float) $order->total,
            'due_amount' => 0,
            'payment_trx_id' => $trx,
        ]);

        PaymentTransaction::where('order_id', $order->id)->where('status', 'pending')->update([
            'trx_id' => $trx,
            'status' => 'completed',
            'notes' => 'Executed via bKash Tokenized Checkout API',
            'verified_at' => now(),
        ]);

        return redirect()->to(URL::temporarySignedRoute('order.success', now()->addHours(24), [
            'orderNumber' => $order->order_number,
        ]))->with('success', 'bKash payment confirmed! TrxID: '.$trx);
    }

    public function success(Request $request, string $orderNumber): View|RedirectResponse
    {
        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();

        $isOwner = Auth::check() && (Auth::user()->isAdmin() || ($order->user_id !== null && (int) $order->user_id === (int) Auth::id()));
        $inSession = in_array($order->order_number, (array) $request->session()->get('recent_orders', []), true);

        if (! $request->hasValidSignature() && ! $isOwner && ! $inSession) {
            return redirect()
                ->route('order.track', ['order_number' => $order->order_number])
                ->with('error', 'Please verify your mobile number to view this order invoice.');
        }

        return view('store.order-success', compact('order'));
    }

    public function track(Request $request): View
    {
        $order = null;
        $searched = $request->filled('order_number');
        $verificationRequired = false;

        if ($searched) {
            $orderNumber = strtoupper(trim((string) $request->input('order_number')));
            $candidate = Order::with('items')->where('order_number', $orderNumber)->first();

            if ($candidate) {
                $isOwnerOrAdmin = Auth::check() && (Auth::user()->isAdmin() || ($candidate->user_id !== null && (int) $candidate->user_id === (int) Auth::id()));
                $inSession = in_array($candidate->order_number, (array) $request->session()->get('recent_orders', []), true);

                if ($isOwnerOrAdmin || $inSession) {
                    $order = $candidate;
                } elseif ($request->filled('phone')) {
                    $inputPhone = LostCustomer::normalizeBdPhone($request->input('phone')) ?? preg_replace('/\D+/', '', (string) $request->input('phone'));
                    $orderPhone = LostCustomer::normalizeBdPhone($candidate->customer_phone) ?? preg_replace('/\D+/', '', (string) $candidate->customer_phone);

                    if ($inputPhone !== '' && $inputPhone === $orderPhone) {
                        $order = $candidate;
                    }
                } else {
                    $verificationRequired = true;
                }
            }
        }

        return view('store.track-order', compact('order', 'searched', 'verificationRequired'));
    }
}
