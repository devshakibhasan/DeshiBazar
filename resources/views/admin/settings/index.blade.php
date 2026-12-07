@extends('layouts.admin')

@section('title', 'Settings & Local Configuration — Admin')
@section('heading', 'Settings & Bangladesh Local Configuration')

@section('content')
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-5xl">
        @csrf
        @method('PUT')

        {{-- Store Contact & Brand Info --}}
        <fieldset class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <legend class="px-2 text-sm font-extrabold text-emerald-900">Store Information &amp; Contact Details</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="set-name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Store Name</label>
                    <input id="set-name" type="text" name="store_name" value="{{ old('store_name', $settings['store_name']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="set-tagline" class="block text-xs font-bold uppercase text-slate-600 mb-1">Store Tagline</label>
                    <input id="set-tagline" type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline']) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="set-phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Hotline / Support Phone</label>
                    <input id="set-phone" type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="set-email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Support Email</label>
                    <input id="set-email" type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="set-address" class="block text-xs font-bold uppercase text-slate-600 mb-1">Bangladesh Warehouse / Office Address</label>
                <input id="set-address" type="text" name="store_address" value="{{ old('store_address', $settings['store_address']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        </fieldset>

        {{-- Bangladesh VAT / Tax & Invoice Template --}}
        <fieldset class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <legend class="px-2 text-sm font-extrabold text-emerald-900">Bangladesh VAT / Tax &amp; Invoice Template</legend>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-800 cursor-pointer">
                    <input type="checkbox" name="vat_enabled" value="1" @checked(($settings['vat_enabled'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                    Enable VAT on Checkout Invoices
                </label>
                <div>
                    <label for="set-vat-rate" class="block text-xs font-bold uppercase text-slate-600 mb-1">VAT Rate (%)</label>
                    <input id="set-vat-rate" type="number" step="0.01" min="0" max="50" name="vat_rate" value="{{ old('vat_rate', $settings['vat_rate']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="set-vat-bin" class="block text-xs font-bold uppercase text-slate-600 mb-1">BIN / Mushak Registration #</label>
                    <input id="set-vat-bin" type="text" name="vat_bin" value="{{ old('vat_bin', $settings['vat_bin']) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="set-logo-file" class="block text-xs font-bold uppercase text-slate-600 mb-1">Upload Invoice Logo (PNG/JPG)</label>
                    <input id="set-logo-file" type="file" name="invoice_logo_file" accept="image/*" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-slate-50">
                    @if(!empty($settings['invoice_logo']))
                        <p class="mt-1.5 text-xs text-emerald-700">Current logo: <span class="font-mono">{{ $settings['invoice_logo'] }}</span></p>
                    @endif
                </div>
                <div>
                    <label for="set-logo-url" class="block text-xs font-bold uppercase text-slate-600 mb-1">Or Invoice Logo URL / Path</label>
                    <input id="set-logo-url" type="text" name="invoice_logo_url" value="{{ old('invoice_logo_url', $settings['invoice_logo']) }}" placeholder="/storage/branding/logo.png" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div>
                <label for="set-inv-terms" class="block text-xs font-bold uppercase text-slate-600 mb-1">Invoice Footer Terms</label>
                <textarea id="set-inv-terms" name="invoice_footer_terms" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('invoice_footer_terms', $settings['invoice_footer_terms']) }}</textarea>
            </div>
        </fieldset>

        {{-- Currency, Locale & Inventory Defaults --}}
        <fieldset class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <legend class="px-2 text-sm font-extrabold text-emerald-900">Currency, Locale &amp; Stock Visibility</legend>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-center">
                <div>
                    <label for="set-curr-code" class="block text-xs font-bold uppercase text-slate-600 mb-1">Currency Code</label>
                    <select id="set-curr-code" name="currency_code" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="BDT" @selected($settings['currency_code'] === 'BDT')>BDT (Bangladeshi Taka)</option>
                        <option value="USD" @selected($settings['currency_code'] === 'USD')>USD ($)</option>
                    </select>
                </div>
                <div>
                    <label for="set-curr-sym" class="block text-xs font-bold uppercase text-slate-600 mb-1">Currency Symbol</label>
                    <input id="set-curr-sym" type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                {{-- <div>
                    <label for="set-locale" class="block text-xs font-bold uppercase text-slate-600 mb-1">Default Storefront Locale</label>
                    <select id="set-locale" name="default_locale" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                        <option value="en" @selected($settings['default_locale'] === 'en')>English (en)</option>
                        <option value="bn" @selected($settings['default_locale'] === 'bn')>বাংলা / Bangla (bn)</option>
                    </select>
                </div> --}}
                <div>
                    <label for="set-low-stock" class="block text-xs font-bold uppercase text-slate-600 mb-1">Low-Stock Threshold</label>
                    <input id="set-low-stock" type="number" min="1" max="500" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2.5 text-sm font-semibold text-slate-800 cursor-pointer">
                <input type="checkbox" name="auto_hide_out_of_stock" value="1" @checked(($settings['auto_hide_out_of_stock'] ?? '0') === '1') class="h-4 w-4 accent-emerald-700">
                Auto-hide out-of-stock products from storefront catalog
            </label>
        </fieldset>

        {{-- Social Links & Store Policies --}}
        <fieldset class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <legend class="px-2 text-sm font-extrabold text-emerald-900">Social Links &amp; Customer Policies</legend>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="set-wa" class="block text-xs font-bold uppercase text-slate-600 mb-1">WhatsApp Number</label>
                    <input id="set-wa" type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="set-fb" class="block text-xs font-bold uppercase text-slate-600 mb-1">Facebook Page URL</label>
                    <input id="set-fb" type="text" name="facebook_url" value="{{ old('facebook_url', $settings['facebook_url']) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="set-ig" class="block text-xs font-bold uppercase text-slate-600 mb-1">Instagram URL</label>
                    <input id="set-ig" type="text" name="instagram_url" value="{{ old('instagram_url', $settings['instagram_url']) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="set-ret-pol" class="block text-xs font-bold uppercase text-slate-600 mb-1">Return Policy</label>
                    <textarea id="set-ret-pol" name="return_policy" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('return_policy', $settings['return_policy']) }}</textarea>
                </div>
                <div>
                    <label for="set-priv-pol" class="block text-xs font-bold uppercase text-slate-600 mb-1">Privacy Policy</label>
                    <textarea id="set-priv-pol" name="privacy_policy" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('privacy_policy', $settings['privacy_policy']) }}</textarea>
                </div>
                <div>
                    <label for="set-terms-pol" class="block text-xs font-bold uppercase text-slate-600 mb-1">Terms &amp; Conditions</label>
                    <textarea id="set-terms-pol" name="terms_conditions" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('terms_conditions', $settings['terms_conditions']) }}</textarea>
                </div>
            </div>
        </fieldset>

        <div class="flex justify-end">
            <button type="submit" class="rounded-2xl bg-emerald-800 px-6 py-3 text-sm font-extrabold text-white shadow hover:bg-emerald-900 cursor-pointer">
                💾 Save All Store &amp; Local Configuration
            </button>
        </div>
    </form>
@endsection
