@extends('layouts.store')

@section('title', 'Admin Two-Factor Verification — DeshiBazar')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm space-y-5">
        <div class="text-center space-y-2">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-2xl">🔐</span>
            <h1 class="text-xl font-black text-slate-900">Two-Factor Authentication</h1>
            <p class="text-xs text-slate-500">Enter the 6-digit code from your authenticator app or one of your 8-character recovery codes.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-900">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('two-factor.verify') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="twofa-code" class="block text-xs font-bold uppercase text-slate-600 mb-1.5">Authenticator or Recovery Code</label>
                <input id="twofa-code" type="text" name="code" required autofocus autocomplete="one-time-code"
                    placeholder="123456 or XXXX-YYYY"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-center font-mono text-lg tracking-widest uppercase">
            </div>

            <button type="submit" class="w-full rounded-xl bg-emerald-800 py-3 text-sm font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                Verify &amp; Enter Admin Panel
            </button>
        </form>

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-500 hover:underline">&larr; Back to Login</a>
        </div>
    </div>
</div>
@endsection
