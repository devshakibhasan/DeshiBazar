<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\BangladeshData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Renders promotional single/multi-product landing pages and handles direct inline COD/bKash orders.
 */
class LandingPageController extends Controller
{
    public function show(string $slug): View
    {
        $landingPage = LandingPage::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $landingPage->increment('views_count');

        $products = $landingPage->resolvedProducts();
        abort_if($products->isEmpty(), 404);

        $primaryProduct = $products->first();
        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();
        $deliveryZones = BangladeshData::DELIVERY_ZONES;
        $paymentMethods = BangladeshData::PAYMENT_METHODS;
        $user = Auth::user();

        return view('store.landing-page', compact(
            'landingPage',
            'products',
            'primaryProduct',
            'districts',
            'districtThanas',
            'deliveryZones',
            'paymentMethods',
            'user'
        ));
    }

    public function placeOrder(Request $request, string $slug): RedirectResponse
    {
        $landingPage = LandingPage::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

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
                Rule::requiredIf(fn (): bool => in_array($request->input('payment_method'), ['bkash', 'nagad'], true)),
                'nullable',
                'string',
                'min:5',
                'max:80',
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
            'district.required' => 'Please select your Delivery District.',
            'area.required' => 'Please select your Thana / Area before confirming your order.',
            'area.in' => 'Please select a valid Thana / Area for the chosen District.',
            'payment_trx_id.required' => 'Please enter your bKash/Nagad Transaction ID (TrxID).',
            'items.required' => 'Please select at least one product to order.',
        ]);

        $allowedIds = array_map('intval', (array) $landingPage->product_ids);
        $selectedQuantities = [];

        foreach ($validated['items'] as $productId => $qty) {
            $id = (int) $productId;
            $q = (int) $qty;
            if ($q > 0 && in_array($id, $allowedIds, true)) {
                $selectedQuantities[$id] = $q;
            }
        }

        if ($selectedQuantities === []) {
            return back()->withInput()->with('error', 'Please select at least one product with quantity 1 or more.');
        }

        $resolvedDivision = BangladeshData::divisionForDistrict($validated['district']);

        $order = DB::transaction(function () use ($validated, $selectedQuantities, $resolvedDivision, $landingPage): Order {
            $products = Product::active()
                ->whereIn('id', array_keys($selectedQuantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            $lineItems = [];

            foreach ($selectedQuantities as $productId => $requestedQty) {
                $product = $products->get($productId);
                if (! $product || $product->stock < 1 || $product->stock < $requestedQty) {
                    $name = $product ? $product->name : 'Selected product';
                    $avail = $product ? $product->stock : 0;
                    throw ValidationException::withMessages([
                        'items' => "Sorry, {$name} has only {$avail} item(s) left in stock.",
                    ]);
                }

                $qty = $requestedQty;
                $unitPrice = (float) $product->price;
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            if ($lineItems === []) {
                throw ValidationException::withMessages([
                    'items' => 'Selected items are out of stock.',
                ]);
            }

            $shipping = BangladeshData::calculateShipping($validated['delivery_zone'], $subtotal);
            $total = round($subtotal + $shipping, 2);
            $orderNumber = 'DB-'.now()->format('Y').'-'.str_pad((string) (Order::max('id') + 1001), 4, '0', STR_PAD_LEFT);

            $paymentStatus = match ($validated['payment_method']) {
                'card' => 'paid',
                'bkash', 'nagad' => 'pending_verification',
                default => 'unpaid',
            };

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
                'payment_trx_id' => $validated['payment_trx_id'] ?? null,
                'payment_status' => $paymentStatus,
                'order_status' => 'pending',
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'shipping_cost' => $shipping,
                'total' => $total,
                'notes' => trim((! empty($validated['notes']) ? $validated['notes'].' | ' : '')."Landing Page: {$landingPage->title}"),
            ]);

            foreach ($lineItems as $row) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $row['product']->id,
                    'product_name' => $row['product']->name,
                    'product_image' => $row['product']->image,
                    'unit_price' => $row['unit_price'],
                    'quantity' => $row['quantity'],
                    'line_total' => $row['line_total'],
                ]);

                $row['product']->decrement('stock', $row['quantity']);
            }

            $landingPage->increment('orders_count');

            return $order;
        });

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

        $recent = (array) $request->session()->get('recent_orders', []);
        $recent[] = $order->order_number;
        $request->session()->put('recent_orders', array_slice(array_unique($recent), -10));

        return redirect()->to(URL::temporarySignedRoute('order.success', now()->addHours(24), [
            'orderNumber' => $order->order_number,
        ]));
    }
}
