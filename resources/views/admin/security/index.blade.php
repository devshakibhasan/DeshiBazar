@extends('layouts.admin')

@section('title', 'Security & Integrations — Admin')
@section('heading', 'Security, 2FA, Tracking Pixels, Webhooks & Backups')

@section('content')
    <div class="space-y-6">
        {{-- 1. Two-Factor Authentication (2FA) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Admin Two-Factor Authentication (TOTP 2FA)</h2>
                        <p class="text-xs text-slate-500">Protect admin logins with Google Authenticator, Authy, 1Password, or recovery codes.</p>
                    </div>
                    @if($user->hasTwoFactorEnabled())
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800">🔐 2FA Active</span>
                    @elseif($user->two_factor_secret)
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-black text-amber-800">⏳ Pending Confirmation</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Disabled</span>
                    @endif
                </div>

                @if(! $user->two_factor_secret)
                    <form action="{{ route('admin.security.2fa.enable') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                            Enable Two-Factor Authentication
                        </button>
                    </form>
                @elseif(! $user->hasTwoFactorEnabled())
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-3 text-xs">
                        <p class="font-bold text-amber-950">Step 1: Scan QR Code with Google Authenticator / Authy, or copy setup key:</p>
                        @if(!empty($qrDataUri))
                            <div class="flex flex-wrap items-center gap-4">
                                <img src="{{ $qrDataUri }}" alt="Two-Factor Authenticator QR Code" class="h-40 w-40 rounded-2xl border border-amber-300 bg-white p-2 shadow-sm">
                                <div class="flex-1 space-y-2 min-w-[200px]">
                                    <p class="text-[11px] font-bold text-slate-700">Manual Setup Key (SHA1, 6 digits, 30s):</p>
                                    <div class="rounded-xl bg-white border border-amber-200 p-3 font-mono text-sm font-black tracking-wider text-slate-900 select-all">
                                        {{ $user->two_factor_secret }}
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl bg-white border border-amber-200 p-3 font-mono text-sm font-black tracking-wider text-slate-900 select-all">
                                {{ $user->two_factor_secret }}
                            </div>
                        @endif
                        <form action="{{ route('admin.security.2fa.confirm') }}" method="POST" class="flex flex-wrap items-center gap-2 pt-1">
                            @csrf
                            <label for="confirm-2fa-code" class="sr-only">6-digit authenticator code</label>
                            <input id="confirm-2fa-code" type="text" name="code" required placeholder="Enter 6-digit code" class="rounded-xl border border-amber-300 bg-white px-3.5 py-2 font-mono text-sm">
                            <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                                Confirm &amp; Activate 2FA
                            </button>
                        </form>
                    </div>
                @else
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-3 text-xs">
                        <p class="font-bold text-emerald-950">Single-Use Recovery Codes (store securely offline):</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach((array) ($user->two_factor_recovery_codes ?? []) as $rc)
                                <code class="rounded-lg bg-white border border-emerald-200 px-2.5 py-1.5 text-center font-mono font-bold text-slate-800">{{ $rc }}</code>
                            @endforeach
                        </div>
                    </div>
                    <form action="{{ route('admin.security.2fa.disable') }}" method="POST" onsubmit="return confirm('Disable 2FA for your admin account?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            Disable 2FA on My Account
                        </button>
                    </form>
                @endif
            </div>

            <form action="{{ route('admin.security.policy') }}" method="POST" class="lg:col-span-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm flex flex-col justify-between space-y-4">
                @csrf
                <div class="space-y-3">
                    <h2 class="text-base font-extrabold text-slate-900">Admin Access Security Policy</h2>
                    <p class="text-xs text-slate-500">Enforce TOTP two-factor authentication across all staff logins and audit protected routes.</p>
                    <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="two_factor_enforce_admin" value="1" @checked(($settings['two_factor_enforce_admin'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                        Require 2FA policy for privileged admin operations
                    </label>
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-800 cursor-pointer">
                    Save Security Policy
                </button>
            </form>
        </div>

        {{-- 2. Facebook Pixel & Google Analytics --}}
        <form action="{{ route('admin.security.analytics') }}" method="POST" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            @csrf
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Facebook Pixel &amp; Google Analytics (GA4)</h2>
                <p class="text-xs text-slate-500">Automatically injects PageView &amp; Purchase conversion tracking scripts onto the storefront and order confirmation invoice.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="rounded-2xl border border-slate-200 p-4 space-y-3">
                    <label class="flex items-center gap-2 text-xs font-extrabold text-slate-900 cursor-pointer">
                        <input type="checkbox" name="fb_pixel_enabled" value="1" @checked(($settings['fb_pixel_enabled'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                        Enable Meta / Facebook Pixel
                    </label>
                    <div>
                        <label for="sec-fb-pixel" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Facebook Pixel ID (Digits Only)</label>
                        <input id="sec-fb-pixel" type="text" name="fb_pixel_id" value="{{ old('fb_pixel_id', $settings['fb_pixel_id'] ?? '') }}" placeholder="e.g. 123456789012345" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 p-4 space-y-3">
                    <label class="flex items-center gap-2 text-xs font-extrabold text-slate-900 cursor-pointer">
                        <input type="checkbox" name="ga_enabled" value="1" @checked(($settings['ga_enabled'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                        Enable Google Analytics 4 (GA4)
                    </label>
                    <div>
                        <label for="sec-ga-id" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Measurement ID</label>
                        <input id="sec-ga-id" type="text" name="ga_measurement_id" value="{{ old('ga_measurement_id', $settings['ga_measurement_id'] ?? '') }}" placeholder="e.g. G-XXXXXXXXXX" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase">
                    </div>
                </div>
            </div>

            <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                Save Tracking Integrations
            </button>
        </form>

        {{-- 3. Third-Party REST API & Webhooks --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Third-Party API &amp; Webhook Settings</h2>
                    <p class="text-xs text-slate-500">Connect ERPs, courier webhooks, or CRM tools via signed HMAC-SHA256 payloads and Bearer API access.</p>
                </div>
                <form action="{{ route('admin.security.webhooks.test') }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-extrabold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                        ⚡ Send Test Webhook
                    </button>
                </form>
            </div>

            <form action="{{ route('admin.security.integrations') }}" method="POST" class="space-y-4">
                @csrf
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <p class="text-[11px] font-extrabold uppercase text-slate-500">Bearer API Token (GET /api/v1/orders/{orderNumber})</p>
                        <code class="block font-mono text-xs font-bold text-emerald-900 break-all">{{ $settings['api_access_token'] ?: 'Not generated yet — save to generate token' }}</code>
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="regenerate_token" value="1" class="h-4 w-4 accent-amber-600">
                        Regenerate API Token
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="wh-orders" class="block text-xs font-bold uppercase text-slate-600 mb-1">Orders / Fraud Webhook URL</label>
                        <input id="wh-orders" type="url" name="webhook_orders_url" value="{{ old('webhook_orders_url', $settings['webhook_orders_url'] ?? '') }}" placeholder="https://example.com/webhooks/orders" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label for="wh-pay" class="block text-xs font-bold uppercase text-slate-600 mb-1">Payments Webhook URL (Optional)</label>
                        <input id="wh-pay" type="url" name="webhook_payments_url" value="{{ old('webhook_payments_url', $settings['webhook_payments_url'] ?? '') }}" placeholder="https://example.com/webhooks/payments" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label for="wh-sec" class="block text-xs font-bold uppercase text-slate-600 mb-1">HMAC Signing Secret</label>
                        <input id="wh-sec" type="text" name="webhook_secret" value="{{ old('webhook_secret', $settings['webhook_secret'] ?? '') }}" placeholder="whsec_..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                </div>

                @php $selectedEvents = array_filter(explode(',', (string) ($settings['webhook_events'] ?? ''))); @endphp
                <div class="flex flex-wrap gap-3 text-xs font-semibold text-slate-700">
                    @foreach($webhookEvents as $evKey => $evLabel)
                        <label class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 cursor-pointer">
                            <input type="checkbox" name="webhook_events[]" value="{{ $evKey }}" @checked(in_array($evKey, $selectedEvents, true)) class="h-3.5 w-3.5 accent-emerald-700">
                            {{ $evLabel }} (<code class="font-mono text-[11px]">{{ $evKey }}</code>)
                        </label>
                    @endforeach
                </div>

                <p class="text-[11px] text-slate-500">Inbound Courier Sync Webhook: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">POST {{ url('/api/v1/webhooks/courier') }}</code> (HMAC signed via <code class="font-mono">X-DeshiBazar-Signature</code>).</p>

                <button type="submit" class="rounded-xl bg-emerald-800 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                    Save API &amp; Webhook Config
                </button>
            </form>

            @if($webhookLogs->isNotEmpty())
                <div class="pt-3 border-t border-slate-100 overflow-x-auto">
                    <h3 class="text-xs font-extrabold uppercase text-slate-500 mb-2">Recent Webhook Deliveries</h3>
                    <table class="w-full text-xs">
                        <thead class="border-b border-slate-200 text-slate-500">
                            <tr>
                                <th class="py-1.5 text-left">Time</th>
                                <th class="py-1.5 text-left">Event</th>
                                <th class="py-1.5 text-left">URL</th>
                                <th class="py-1.5 text-right">Status</th>
                                <th class="py-1.5 text-right">Duration</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($webhookLogs as $wlog)
                                <tr>
                                    <td class="py-1.5 text-slate-500">{{ $wlog->created_at->format('d M, H:i:s') }}</td>
                                    <td class="py-1.5 font-mono font-bold">{{ $wlog->event }}</td>
                                    <td class="py-1.5 text-slate-600 truncate max-w-xs">{{ $wlog->url }}</td>
                                    <td class="py-1.5 text-right font-bold {{ $wlog->success ? 'text-emerald-700' : 'text-rose-700' }}">HTTP {{ $wlog->status_code }}</td>
                                    <td class="py-1.5 text-right text-slate-500">{{ $wlog->duration_ms }}ms</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- 4. Database Backup & Restore --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Database Backup &amp; One-Click Restore</h2>
                    <p class="text-xs text-slate-500">Create portable snapshots of orders, products, customers, settings, and restore directly or from a downloaded `.json` archive.</p>
                </div>
                <form action="{{ route('admin.security.backups.create') }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-xl bg-emerald-800 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-900 cursor-pointer">
                        💾 Create Backup Now
                    </button>
                </form>
            </div>

            <form action="{{ route('admin.security.backups.restore') }}" method="POST" enctype="multipart/form-data" class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 flex flex-wrap items-center gap-3">
                @csrf
                <span class="text-xs font-extrabold text-amber-950">Upload &amp; Restore Snapshot (.json):</span>
                <input type="file" name="backup_file" accept=".json,application/json" required class="flex-1 min-w-[200px] rounded-xl border border-amber-300 bg-white px-3 py-1.5 text-xs">
                <button type="submit" onclick="return confirm('Restore uploaded backup snapshot? Current data will be replaced by the snapshot.')" class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-emerald-950 hover:bg-amber-400 cursor-pointer">
                    ♻️ Upload &amp; Restore
                </button>
            </form>

            @if($backups === [])
                <p class="text-sm text-slate-500">No backup snapshots saved yet. Click &ldquo;Create Backup Now&rdquo; above to generate your first snapshot.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="py-2 text-left">Snapshot Filename</th>
                                <th class="py-2 text-right">Size</th>
                                <th class="py-2 text-left pl-4">Created</th>
                                <th class="py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($backups as $bak)
                                <tr>
                                    <td class="py-2.5 font-mono text-xs font-bold text-slate-900">{{ $bak['name'] }}</td>
                                    <td class="py-2.5 text-right text-xs text-slate-600">{{ $bak['size_kb'] }} KB</td>
                                    <td class="py-2.5 pl-4 text-xs text-slate-500">{{ $bak['created_at'] }}</td>
                                    <td class="py-2.5 text-right whitespace-nowrap space-x-1.5">
                                        <a href="{{ route('admin.security.backups.download', $bak['name']) }}" class="inline-block rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                            ⬇️ Download
                                        </a>
                                        <form action="{{ route('admin.security.backups.restore') }}" method="POST" class="inline" onsubmit="return confirm('Restore snapshot {{ $bak['name'] }}?')">
                                            @csrf
                                            <input type="hidden" name="backup_name" value="{{ $bak['name'] }}">
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                                                ♻️ Restore
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.security.backups.delete', $bak['name']) }}" method="POST" class="inline" onsubmit="return confirm('Delete snapshot {{ $bak['name'] }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
