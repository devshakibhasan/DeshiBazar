<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Wishlist;
use App\Support\BangladeshData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Authenticated customer dashboard, order history, order cancellation, wishlist, password, and BD profile management.
 */
class AccountController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $orders = Order::with('items')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        $wishlists = Wishlist::with('product.category')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();

        return view('store.account', compact('user', 'orders', 'wishlists', 'districts', 'districtThanas'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'district' => ['required', Rule::in($allDistricts)],
            'area' => ['required', 'string', 'max:100', Rule::in(BangladeshData::thanasForDistrict($request->input('district')))],
            'address' => ['required', 'string', 'max:400'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
            'area.required' => 'Please select your Thana / Area.',
            'area.in' => 'Please select a valid Thana / Area for the chosen District.',
        ]);

        $validated['division'] = BangladeshData::divisionForDistrict($validated['district']);

        $request->user()->update($validated);

        return back()->with('success', 'Your delivery profile has been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Your password has been updated.');
    }

    public function cancelOrder(Request $request, Order $order): RedirectResponse
    {
        abort_if((int) $order->user_id !== (int) $request->user()->id, 403);

        if ($order->order_status !== 'pending') {
            return back()->with('error', 'Only pending orders can be cancelled.');
        }

        DB::transaction(function () use ($order): void {
            $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            if ($locked->order_status !== 'pending') {
                return;
            }

            foreach ($locked->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                }
            }

            $locked->update(['order_status' => 'cancelled']);
        });

        return back()->with('success', "Order {$order->order_number} has been cancelled.");
    }
}
