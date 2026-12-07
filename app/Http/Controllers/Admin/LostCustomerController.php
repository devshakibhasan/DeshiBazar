<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\BangladeshData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin management controller for captured abandoned-checkout leads, lead-to-order conversion, and CSV exports.
 */
class LostCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $lostCustomers = $this->filteredQuery($request)
            ->with('convertedOrder')
            ->paginate(15)
            ->withQueryString();
        $statuses = LostCustomer::STATUSES;

        $stats = [
            'total' => LostCustomer::count(),
            'new' => LostCustomer::where('status', 'new')->count(),
            'contacted' => LostCustomer::where('status', 'contacted')->count(),
            'recovered' => LostCustomer::where('status', 'recovered')->count(),
            'potential_revenue' => (float) LostCustomer::whereIn('status', ['new', 'contacted'])->sum('cart_total'),
        ];
        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();

        return view('admin.lost-customers.index', compact('lostCustomers', 'statuses', 'stats', 'districts', 'districtThanas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'customer_phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', Rule::in($allDistricts)],
            'area' => ['nullable', 'string', 'max:100'],
            'shipping_address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(array_keys(LostCustomer::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
        ]);

        $phone = LostCustomer::normalizeBdPhone($validated['customer_phone']) ?? $validated['customer_phone'];

        LostCustomer::updateOrCreate(
            ['customer_phone' => $phone],
            [
                'customer_name' => $validated['customer_name'] ?? null,
                'district' => $validated['district'] ?? null,
                'area' => $validated['area'] ?? null,
                'shipping_address' => $validated['shipping_address'] ?? null,
                'status' => $validated['status'],
                'admin_notes' => $validated['admin_notes'] ?? null,
                'last_activity_at' => now(),
            ]
        );

        return back()->with('success', "Lead {$phone} saved.");
    }

    public function update(Request $request, LostCustomer $lostCustomer): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', Rule::in($allDistricts)],
            'area' => ['nullable', 'string', 'max:100'],
            'shipping_address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(array_keys(LostCustomer::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $lostCustomer->update($validated);

        return back()->with('success', "Lead {$lostCustomer->customer_phone} updated.");
    }

    /**
     * Convert an abandoned checkout lead into a confirmed Cash on Delivery order after phone follow-up.
     */
    public function convert(LostCustomer $lostCustomer): RedirectResponse
    {
        if ($lostCustomer->converted_order_id) {
            return redirect()
                ->route('admin.orders.show', $lostCustomer->converted_order_id)
                ->with('success', 'This lead was already converted into an order.');
        }

        $capturedItems = array_values(array_filter((array) $lostCustomer->cart_items, fn ($row): bool => is_array($row) && ! empty($row['product_id'])));
        if ($capturedItems === []) {
            return back()->with('error', 'Cannot convert this lead because no cart items were captured.');
        }

        $district = $lostCustomer->district ?: 'Dhaka';
        $allDistricts = BangladeshData::allDistricts();
        if (! in_array($district, $allDistricts, true)) {
            $district = 'Dhaka';
        }
        $division = BangladeshData::divisionForDistrict($district);

        $zone = (string) ($lostCustomer->delivery_zone ?: 'inside_dhaka');
        if (! array_key_exists($zone, BangladeshData::DELIVERY_ZONES)) {
            $zone = $district === 'Dhaka' ? 'inside_dhaka' : 'outside_dhaka';
        }

        $order = DB::transaction(function () use ($lostCustomer, $capturedItems, $district, $division, $zone): Order {
            $subtotal = 0.0;
            $linePayloads = [];

            foreach ($capturedItems as $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail((int) $item['product_id']);
                if ($product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'convert' => "Cannot convert lead: {$product->name} has only {$product->stock} unit(s) left in stock.",
                    ]);
                }

                $variant = isset($item['variant']) ? (string) $item['variant'] : null;
                $unitPrice = $product->resolveUnitPrice($variant);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $linePayloads[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'variant' => $variant,
                    'custom_note' => $item['custom_note'] ?? null,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $shipping = BangladeshData::calculateShipping($zone, $subtotal);
            $total = round($subtotal + $shipping, 2);
            $orderNumber = 'DB-'.now()->format('Y').'-'.str_pad((string) (Order::max('id') + 1001), 4, '0', STR_PAD_LEFT);

            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_name' => $lostCustomer->customer_name ?: 'Recovered Phone Customer',
                'customer_phone' => $lostCustomer->customer_phone,
                'customer_email' => $lostCustomer->customer_email,
                'division' => $division,
                'district' => $district,
                'area' => $lostCustomer->area,
                'shipping_address' => $lostCustomer->shipping_address ?: trim(($lostCustomer->area ? $lostCustomer->area.', ' : '').$district.' (Confirmed by phone)'),
                'delivery_zone' => $zone,
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'order_status' => 'confirmed',
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'shipping_cost' => $shipping,
                'total' => $total,
                'admin_notes' => 'Converted from Lost Customer #'.$lostCustomer->id,
            ]);

            foreach ($linePayloads as $row) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $row['product']->id,
                    'product_name' => $row['product']->name,
                    'product_image' => $row['product']->image,
                    'variant' => $row['variant'],
                    'custom_note' => $row['custom_note'],
                    'unit_price' => $row['unit_price'],
                    'quantity' => $row['quantity'],
                    'line_total' => $row['line_total'],
                ]);

                $row['product']->decrement('stock', $row['quantity']);
            }

            $lostCustomer->update([
                'status' => 'recovered',
                'converted_order_id' => $order->id,
            ]);

            return $order;
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "Recovered lead into confirmed Order {$order->order_number}!");
    }

    public function export(Request $request): StreamedResponse
    {
        $leads = $this->filteredQuery($request)->get();
        $filename = 'deshibazar-lost-customers-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($leads): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Phone',
                'Customer Name',
                'District',
                'Area',
                'Address',
                'Cart Total (BDT)',
                'Status',
                'Notes',
                'Last Active',
            ]);

            foreach ($leads as $lead) {
                fputcsv($out, [
                    BangladeshData::sanitizeCsvCell($lead->customer_phone),
                    BangladeshData::sanitizeCsvCell($lead->customer_name ?? ''),
                    BangladeshData::sanitizeCsvCell($lead->district ?? ''),
                    BangladeshData::sanitizeCsvCell($lead->area ?? ''),
                    BangladeshData::sanitizeCsvCell($lead->shipping_address ?? ''),
                    (string) $lead->cart_total,
                    BangladeshData::sanitizeCsvCell($lead->status),
                    BangladeshData::sanitizeCsvCell($lead->admin_notes ?? ''),
                    optional($lead->last_activity_at ?? $lead->updated_at)->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(LostCustomer $lostCustomer): RedirectResponse
    {
        $phone = $lostCustomer->customer_phone;
        $lostCustomer->delete();

        return back()->with('success', "Lost customer {$phone} removed.");
    }

    public function clearDismissed(): RedirectResponse
    {
        $deleted = LostCustomer::where('status', 'dismissed')->delete();

        return back()->with('success', "Cleared {$deleted} dismissed lead(s).");
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = LostCustomer::orderByDesc('last_activity_at')->latest();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('customer_phone', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('district', 'like', "%{$term}%")
                    ->orWhere('area', 'like', "%{$term}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return $query;
    }
}
