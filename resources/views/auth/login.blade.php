@extends('layouts.store')

@section('title', 'Sign In — DeshiBazar')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-xl shadow-slate-900/5 space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-black text-slate-900">Sign In to DeshiBazar</h1>
            <p class="mt-1 text-sm text-slate-500">Access your orders, saved wishlist, or Admin Console.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs font-semibold text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="login-email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email Address</label>
                <input id="login-email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="login-password" class="block text-xs font-bold uppercase tracking-wider text-slate-600">Password</label>
                    <button type="button" data-toggle-password="login-password" aria-pressed="false" class="text-xs font-bold text-emerald-700 hover:underline cursor-pointer">
                        Show
                    </button>
                </div>
                <input id="login-password" type="password" name="password" autocomplete="current-password" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-sm">
            </div>

            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <input id="remember" type="checkbox" name="remember" class="accent-emerald-700 h-4 w-4">
                    <label for="remember" class="text-xs font-semibold text-slate-600">Keep me signed in</label>
                </div>
                <a href="{{ route('password.request') }}" class="text-xs font-bold text-emerald-700 hover:underline">Forgot password?</a>
            </div>

            <button type="submit" class="w-full rounded-2xl bg-emerald-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-900/15 hover:bg-emerald-700 transition cursor-pointer">
                Sign In
            </button>
        </form>

        @env('local')
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs text-emerald-950 space-y-1">
                <p class="font-extrabold">Demo Accounts (Local Dev):</p>
                <p>Admin: <code class="font-mono font-bold">admin@deshibazar.com</code> / <code class="font-mono font-bold">password</code></p>
                <p>Customer: <code class="font-mono font-bold">customer@deshibazar.com</code> / <code class="font-mono font-bold">password</code></p>
            </div>
        @endenv

        <p class="text-center text-xs text-slate-500">
            New to DeshiBazar? <a href="{{ route('register') }}" class="font-bold text-emerald-700 hover:underline">Create an account</a>
        </p>
    </div>
</div>
@endsection
