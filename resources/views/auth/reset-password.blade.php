@extends('layouts.store')

@section('title', 'Reset Password — DeshiBazar')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-xl shadow-slate-900/5">
        <div class="text-center mb-6">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-800 text-white font-black text-xl">🔒</span>
            <h1 class="mt-3 text-2xl font-black text-slate-900">Create New Password</h1>
            <p class="mt-1 text-sm text-slate-500">Choose a strong password (at least 8 characters).</p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 p-3 text-xs font-semibold text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="reset-email" class="block text-xs font-bold text-slate-700 mb-1">Email Address</label>
                <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-700">
            </div>

            <div>
                <label for="reset-pass" class="block text-xs font-bold text-slate-700 mb-1">New Password</label>
                <div class="relative">
                    <input id="reset-pass" type="password" name="password" required minlength="8" autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm focus:border-emerald-700">
                    <button type="button" data-toggle-password="reset-pass" aria-pressed="false"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-emerald-700 hover:underline cursor-pointer">Show</button>
                </div>
            </div>

            <div>
                <label for="reset-pass-confirm" class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password</label>
                <input id="reset-pass-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-700">
            </div>

            <button type="submit" class="w-full rounded-2xl bg-emerald-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-900/20 hover:bg-emerald-700 transition cursor-pointer">
                Reset Password
            </button>
        </form>
    </div>
</div>
@endsection
