@extends('layouts.store')

@section('title', 'My Account — DeshiBazar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <h1 class="text-3xl font-black text-slate-900">Welcome, {{ $user->name }}</h1>
            <p class="text-sm text-slate-500">{{ $user->email }} &bull; {{ $user->phone }}</p>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">
                Sign Out
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Orders --}}
        <div class="lg:col-span-8 space-y-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-extrabold text-slate-900 mb-4">Order History</h2>
                @if($orders->isEmpty())
                    <p class="text-sm text-slate-500">You haven't placed any orders yet.</p>
                @else
                    <div class="table-wrapper" tabindex="0" role="region" aria-label="My Orders">
                        <table class="responsive-table text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                                <tr>
                                    <th class="p-3">Order</th>
                                    <th class="p-3">Date</th>
                                    <th class="p-3">Status</th>
                                    <th class="p-3">Total</th>
                                    <th class="p-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($orders as $order)
                                    <tr>
                                        <td data-label="Order" class="p-3 font-mono font-bold text-emerald-800">{{ $order->order_number }}</td>
                                        <td data-label="Date" class="p-3 text-slate-600">{{ $order->created_at->format('d M Y') }}</td>
                                        <td data-label="Status" class="p-3">
                                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 capitalize">{{ $order->order_status }}</span>
                                        </td>
                                        <td data-label="Total" class="p-3 font-bold">@bdt($order->total)</td>
                                        <td data-label="Action" class="p-3 text-right">
                                            <div class="inline-flex items-center gap-3">
                                                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('order.success', $order->order_number) }}" class="text-xs font-bold text-emerald-700 hover:underline">Invoice →</a>
                                                @if($order->order_status === 'pending')
                                                    <form action="{{ route('account.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Cancel order {{ $order->order_number }}? Stock will be restored.');">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                            Cancel
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $orders->links() }}</div>
                @endif
            </div>

            {{-- Wishlist --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-extrabold text-slate-900 mb-4">Saved Wishlist ({{ $wishlists->count() }})</h2>
                @if($wishlists->isEmpty())
                    <p class="text-sm text-slate-500">Click the heart icon on any product to save it here.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($wishlists as $wish)
                            @if($wish->product)
                                @include('partials.product-card', ['product' => $wish->product])
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Profile & Security Forms --}}
        <div class="lg:col-span-4 space-y-6">
            <form action="{{ route('account.profile.update') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                @method('PUT')
                <h2 class="text-lg font-extrabold text-slate-900">Delivery Profile</h2>

                @if($errors->hasAny(['name', 'phone', 'district', 'area', 'address']))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-semibold text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label for="prof-name" class="block text-xs font-bold text-slate-600 mb-1">Full Name</label>
                    <input id="prof-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="prof-phone" class="block text-xs font-bold text-slate-600 mb-1">Mobile (BD)</label>
                    <input id="prof-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="prof-district" class="block text-xs font-bold text-slate-600 mb-1">District (64 Districts) *</label>
                    <select id="prof-district" name="district" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        @php $selectedDistrict = old('district', $user->district ?? 'Dhaka'); @endphp
                        @foreach($districts as $dist)
                            <option value="{{ $dist }}" @selected($selectedDistrict === $dist)>{{ $dist }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prof-area" class="block text-xs font-bold text-slate-600 mb-1">Thana / Area *</label>
                    <select id="prof-area" name="area" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                        <option value="">Select Thana / Area...</option>
                    </select>
                </div>
                <div>
                    <label for="prof-addr" class="block text-xs font-bold text-slate-600 mb-1">Address</label>
                    <textarea id="prof-addr" name="address" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">{{ old('address', $user->address) }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-800 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 cursor-pointer">
                    Save Profile
                </button>
            </form>

            <form action="{{ route('account.password.update') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                @csrf
                @method('PUT')
                <h2 class="text-lg font-extrabold text-slate-900">Change Password</h2>

                @if($errors->hasAny(['current_password', 'password']))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-semibold text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label for="acc-current-pw" class="block text-xs font-bold text-slate-600 mb-1">Current Password</label>
                    <div class="relative">
                        <input id="acc-current-pw" type="password" name="current_password" required autocomplete="current-password"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 pr-16 text-sm">
                        <button type="button" data-toggle-password="acc-current-pw" aria-pressed="false"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-emerald-700 hover:underline cursor-pointer">Show</button>
                    </div>
                </div>
                <div>
                    <label for="acc-new-pw" class="block text-xs font-bold text-slate-600 mb-1">New Password</label>
                    <div class="relative">
                        <input id="acc-new-pw" type="password" name="password" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 pr-16 text-sm">
                        <button type="button" data-toggle-password="acc-new-pw" aria-pressed="false"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-emerald-700 hover:underline cursor-pointer">Show</button>
                    </div>
                </div>
                <div>
                    <label for="acc-confirm-pw" class="block text-xs font-bold text-slate-600 mb-1">Confirm New Password</label>
                    <input id="acc-confirm-pw" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-slate-900 py-2.5 text-sm font-bold text-white hover:bg-emerald-800 cursor-pointer">
                    Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const districtThanas = @json($districtThanas);
    const districtSelect = document.getElementById('prof-district');
    const areaSelect = document.getElementById('prof-area');
    const initialArea = @json(old('area', $user->area ?? ''));

    function populateAreas(district, chosen = '') {
        if (!areaSelect) return;
        const thanas = districtThanas[district] || [];
        areaSelect.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = thanas.length ? `Select Thana in ${district}...` : 'Select Thana / Area...';
        areaSelect.appendChild(placeholder);

        thanas.forEach((thana) => {
            const opt = document.createElement('option');
            opt.value = thana;
            opt.textContent = thana;
            if (chosen && chosen === thana) {
                opt.selected = true;
            }
            areaSelect.appendChild(opt);
        });
    }

    if (districtSelect && areaSelect) {
        populateAreas(districtSelect.value, initialArea);
        districtSelect.addEventListener('change', () => populateAreas(districtSelect.value, ''));
    }
});
</script>
@endsection
