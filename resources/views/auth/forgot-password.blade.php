@extends('layouts.store')

@section('title', 'Forgot Password — DeshiBazar')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-xl shadow-slate-900/5">
        <div class="text-center mb-6">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-800 text-white font-black text-xl">🔑</span>
            <h1 class="mt-3 text-2xl font-black text-slate-900">Forgot Password?</h1>
            <p class="mt-1 text-sm text-slate-500">Enter your registered email and we'll send a password reset link.</p>
        </div>

        @if(session('status'))
            <div role="status" class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-900">
                ✅ {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 p-3 text-xs font-semibold text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="forgot-email" class="block text-xs font-bold text-slate-700 mb-1">Email Address</label>
                <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-700">
            </div>

            <button type="submit" class="w-full rounded-2xl bg-emerald-800 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-900/20 hover:bg-emerald-700 transition cursor-pointer">
                Send Password Reset Link
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-500">
            Remembered your password? <a href="{{ route('login') }}" class="font-bold text-emerald-700 hover:underline">Back to Sign In</a>
        </p>
    </div>
</div>
@endsection
