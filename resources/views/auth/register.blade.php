@extends('layouts.store')

@section('title', 'Create Account — DeshiBazar')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-xl shadow-slate-900/5 space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-black text-slate-900">Join DeshiBazar</h1>
            <p class="mt-1 text-sm text-slate-500">Fast checkout and live order tracking across Bangladesh.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800 space-y-1">
                @foreach($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="reg-name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Full Name</label>
                <input id="reg-name" type="text" name="name" autocomplete="name" value="{{ old('name') }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
            </div>
            <div>
                <label for="reg-email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email</label>
                <input id="reg-email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="reg-phone" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Phone (BD)</label>
                    <input id="reg-phone" type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}" placeholder="017XXXXXXXX" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
                </div>
                <div>
                    <label for="reg-div" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Division</label>
                    <select id="reg-div" name="division" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm bg-white">
                        @foreach($divisions as $div)
                            <option value="{{ $div }}" @selected(old('division') === $div)>{{ $div }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="reg-password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Password (8+ chars)</label>
                    <button type="button" data-toggle-password="reg-password" aria-pressed="false" class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer">
                        Show
                    </button>
                </div>
                <input id="reg-password" type="password" name="password" autocomplete="new-password" minlength="8" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
            </div>
            <div>
                <label for="reg-password-confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Confirm Password</label>
                <input id="reg-password-confirm" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
            </div>

            <button type="submit" class="w-full rounded-2xl bg-emerald-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-900/15 hover:bg-emerald-700 transition cursor-pointer">
                Create Account
            </button>
        </form>

        <p class="text-center text-xs text-slate-500">
            Already registered? <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:underline">Sign In</a>
        </p>
    </div>
</div>
@endsection
