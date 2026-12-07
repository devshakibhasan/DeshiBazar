<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin settings & Bangladesh local configuration controller (VAT, Invoice template, Currency/Locale, Contact/Social/Policies).
 */
class SettingsController extends Controller
{
    public function index(): View
    {
        $settings = StoreSetting::allSettings();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_tagline' => ['nullable', 'string', 'max:200'],
            'support_phone' => ['required', 'string', 'max:30'],
            'support_email' => ['required', 'email', 'max:150'],
            'store_address' => ['required', 'string', 'max:400'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'facebook_url' => ['nullable', 'string', 'max:255'],
            'instagram_url' => ['nullable', 'string', 'max:255'],
            'return_policy' => ['nullable', 'string', 'max:2000'],
            'privacy_policy' => ['nullable', 'string', 'max:2000'],
            'terms_conditions' => ['nullable', 'string', 'max:2000'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'vat_bin' => ['nullable', 'string', 'max:80'],
            'invoice_logo_file' => ['nullable', 'image', 'max:2048'],
            'invoice_logo_url' => ['nullable', 'string', 'max:255'],
            'invoice_footer_terms' => ['nullable', 'string', 'max:1000'],
            'currency_code' => ['required', 'in:BDT,USD'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'default_locale' => ['required', 'in:en,bn'],
            'low_stock_threshold' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $logoPath = StoreSetting::getValue('invoice_logo');
        if ($request->hasFile('invoice_logo_file')) {
            $stored = $request->file('invoice_logo_file')->store('branding', 'public');
            $logoPath = '/storage/'.$stored;
        } elseif (isset($validated['invoice_logo_url'])) {
            $typedLogo = trim((string) $validated['invoice_logo_url']);
            if ($typedLogo === '' || Product::isSafeImagePath($typedLogo)) {
                $logoPath = $typedLogo;
            }
        }

        StoreSetting::setMany([
            'store_name' => $validated['store_name'],
            'store_tagline' => $validated['store_tagline'] ?? '',
            'support_phone' => $validated['support_phone'],
            'support_email' => $validated['support_email'],
            'store_address' => $validated['store_address'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? '',
            'facebook_url' => $validated['facebook_url'] ?? '',
            'instagram_url' => $validated['instagram_url'] ?? '',
            'return_policy' => $validated['return_policy'] ?? '',
            'privacy_policy' => $validated['privacy_policy'] ?? '',
            'terms_conditions' => $validated['terms_conditions'] ?? '',
            'vat_enabled' => $request->boolean('vat_enabled') ? '1' : '0',
            'vat_rate' => (string) $validated['vat_rate'],
            'vat_bin' => $validated['vat_bin'] ?? '',
            'invoice_logo' => $logoPath,
            'invoice_footer_terms' => $validated['invoice_footer_terms'] ?? '',
            'currency_code' => $validated['currency_code'],
            'currency_symbol' => $validated['currency_symbol'],
            'default_locale' => $validated['default_locale'],
            'auto_hide_out_of_stock' => $request->boolean('auto_hide_out_of_stock') ? '1' : '0',
            'low_stock_threshold' => (string) $validated['low_stock_threshold'],
        ]);

        return back()->with('success', 'Store, VAT, invoice & localization settings saved.');
    }
}
