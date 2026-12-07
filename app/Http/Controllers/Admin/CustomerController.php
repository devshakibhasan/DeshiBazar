<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Support\BangladeshData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin customer directory and saved-wishlist full CRUD controller.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('order_status', '!=', 'cancelled')], 'total')
            ->where('role', 'customer')
            ->latest();

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        if ($request->filled('division')) {
            $query->where('division', (string) $request->input('division'));
        }

        $customers = $query->paginate(15)->withQueryString();
        $divisions = BangladeshData::divisions();
        $districts = BangladeshData::allDistricts();
        $districtThanas = BangladeshData::districtThanas();

        return view('admin.customers.index', compact('customers', 'divisions', 'districts', 'districtThanas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'district' => ['required', Rule::in($allDistricts)],
            'area' => ['required', 'string', 'max:100', Rule::in(BangladeshData::thanasForDistrict($request->input('district')))],
            'address' => ['nullable', 'string', 'max:400'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
            'area.required' => 'Please select a Thana / Area.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => 'customer',
            'division' => BangladeshData::divisionForDistrict($validated['district']),
            'district' => $validated['district'],
            'area' => $validated['area'],
            'address' => $validated['address'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Customer created successfully.');
    }

    public function show(User $customer): View
    {
        abort_if($customer->isAdmin(), 404);

        $customer->load([
            'orders' => fn ($q) => $q->withCount('items')->latest(),
            'reviews.product',
            'wishlists.product',
        ]);
        $products = Product::active()->orderBy('name')->get(['id', 'name', 'price']);

        return view('admin.customers.show', compact('customer', 'products'));
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 403, 'Admin accounts cannot be modified from Customers.');

        $allDistricts = BangladeshData::allDistricts();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($customer->id)],
            'phone' => ['required', 'string', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'district' => ['required', Rule::in($allDistricts)],
            'area' => ['required', 'string', 'max:100', Rule::in(BangladeshData::thanasForDistrict($request->input('district')))],
            'address' => ['nullable', 'string', 'max:400'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678).',
            'area.required' => 'Please select a Thana / Area.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'division' => BangladeshData::divisionForDistrict($validated['district']),
            'district' => $validated['district'],
            'area' => $validated['area'],
            'address' => $validated['address'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $customer->update($payload);

        return back()->with('success', "Customer \"{$customer->name}\" updated.");
    }

    public function storeWishlist(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
        ]);

        Wishlist::firstOrCreate([
            'user_id' => $customer->id,
            'product_id' => $validated['product_id'],
        ]);

        return back()->with('success', 'Product added to customer wishlist.');
    }

    public function destroyWishlist(User $customer, Wishlist $wishlist): RedirectResponse
    {
        abort_if((int) $wishlist->user_id !== (int) $customer->id, 404);
        $wishlist->delete();

        return back()->with('success', 'Wishlist item removed.');
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 403, 'Admin accounts cannot be deleted.');

        $name = $customer->name;
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', "Customer \"{$name}\" deleted.");
    }
}
