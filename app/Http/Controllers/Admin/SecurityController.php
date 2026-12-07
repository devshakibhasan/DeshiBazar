<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\BackupService;
use App\Services\TwoFactorService;
use App\Services\WebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Admin Security & Integrations: 2FA setup, Facebook Pixel & Google Analytics, API/Webhooks, and Backup/Restore.
 */
class SecurityController extends Controller
{
    public function __construct(
        public TwoFactorService $twoFactor,
        public WebhookService $webhooks,
        public BackupService $backups,
    ) {}

    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $settings = StoreSetting::allSettings();
        $backups = $this->backups->listBackups();
        $webhookLogs = WebhookLog::latest()->take(20)->get();
        $webhookEvents = WebhookService::EVENTS;
        $totpUri = $user->two_factor_secret
            ? $this->twoFactor->otpauthUri($user, (string) $user->two_factor_secret)
            : null;
        $qrDataUri = $totpUri ? $this->twoFactor->qrSvgDataUri($totpUri) : null;

        return view('admin.security.index', compact(
            'user',
            'settings',
            'backups',
            'webhookLogs',
            'webhookEvents',
            'totpUri',
            'qrDataUri'
        ));
    }

    public function enableTwoFactor(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $secret = $this->twoFactor->generateSecret();
        $recovery = $this->twoFactor->generateRecoveryCodes();

        $user->update([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recovery,
            'two_factor_confirmed_at' => null,
        ]);

        return back()->with('success', '2FA secret generated. Verify a 6-digit authenticator code below to activate 2FA.');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        if (! $user->two_factor_secret) {
            return back()->with('error', 'Generate a 2FA secret key first.');
        }

        if (! $this->twoFactor->verifyCode((string) $user->two_factor_secret, $validated['code'])) {
            return back()->withErrors(['code' => 'Invalid 6-digit authenticator code. Ensure device time is synced and retry.']);
        }

        $user->update([
            'two_factor_confirmed_at' => now(),
        ]);

        return back()->with('success', 'Two-Factor Authentication (2FA) is now active on your admin account.');
    }

    public function disableTwoFactor(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        return back()->with('success', 'Two-Factor Authentication disabled for your account.');
    }

    public function updateSecurityPolicy(Request $request): RedirectResponse
    {
        StoreSetting::setMany([
            'two_factor_enforce_admin' => $request->boolean('two_factor_enforce_admin') ? '1' : '0',
        ]);

        return back()->with('success', 'Admin 2FA security policy updated.');
    }

    public function updateAnalytics(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fb_pixel_id' => ['nullable', 'string', 'max:40', 'regex:/^[0-9]*$/'],
            'ga_measurement_id' => ['nullable', 'string', 'max:40', 'regex:/^(G-[A-Z0-9]+|UA-[0-9-]+)?$/i'],
        ], [
            'fb_pixel_id.regex' => 'Facebook Pixel ID must contain digits only.',
            'ga_measurement_id.regex' => 'Google Analytics Measurement ID must look like G-XXXXXXXXXX.',
        ]);

        StoreSetting::setMany([
            'fb_pixel_enabled' => $request->boolean('fb_pixel_enabled') ? '1' : '0',
            'fb_pixel_id' => trim((string) ($validated['fb_pixel_id'] ?? '')),
            'ga_enabled' => $request->boolean('ga_enabled') ? '1' : '0',
            'ga_measurement_id' => strtoupper(trim((string) ($validated['ga_measurement_id'] ?? ''))),
        ]);

        return back()->with('success', 'Facebook Pixel & Google Analytics settings saved.');
    }

    public function updateIntegrations(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'webhook_orders_url' => ['nullable', 'url', 'max:255'],
            'webhook_payments_url' => ['nullable', 'url', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'max:120'],
            'webhook_events' => ['nullable', 'array'],
            'webhook_events.*' => ['string'],
        ]);

        $token = StoreSetting::getValue('api_access_token');
        if ($request->boolean('regenerate_token') || $token === '') {
            $token = 'dsb_live_'.Str::random(32);
        }

        $events = array_values(array_intersect(
            array_keys(WebhookService::EVENTS),
            array_map('strval', $validated['webhook_events'] ?? [])
        ));

        StoreSetting::setMany([
            'api_access_token' => $token,
            'webhook_orders_url' => trim((string) ($validated['webhook_orders_url'] ?? '')),
            'webhook_payments_url' => trim((string) ($validated['webhook_payments_url'] ?? '')),
            'webhook_secret' => trim((string) ($validated['webhook_secret'] ?? '')),
            'webhook_events' => implode(',', $events),
        ]);

        return back()->with('success', 'API token & webhook endpoints saved.');
    }

    public function testWebhook(): RedirectResponse
    {
        $log = $this->webhooks->dispatch('webhook.test', [
            'store' => StoreSetting::getValue('store_name', 'DeshiBazar'),
            'initiated_by' => Auth::user()?->name ?? 'Admin',
        ]);

        if (! $log) {
            return back()->with('error', 'Configure a valid Webhook URL before sending a test event.');
        }

        return back()->with(
            $log->success ? 'success' : 'error',
            "Webhook test dispatched to {$log->url} (HTTP {$log->status_code}, {$log->duration_ms}ms)."
        );
    }

    public function createBackup(): RedirectResponse
    {
        $filename = $this->backups->createBackup();

        return back()->with('success', "Database snapshot backup created: {$filename}");
    }

    public function downloadBackup(string $filename): BinaryFileResponse|RedirectResponse
    {
        $path = $this->backups->resolveSafePath($filename);
        if (! $path) {
            return back()->with('error', 'Backup file not found.');
        }

        return response()->download($path, basename($path), ['Content-Type' => 'application/json']);
    }

    public function restoreBackup(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_name' => ['nullable', 'string', 'max:120'],
            'backup_file' => ['nullable', 'file', 'mimes:json,txt', 'max:10240'],
        ]);

        try {
            if ($request->hasFile('backup_file')) {
                $path = (string) $request->file('backup_file')->getRealPath();
                $counts = $this->backups->restoreFromFile($path);
            } elseif ($request->filled('backup_name')) {
                $path = $this->backups->resolveSafePath((string) $request->input('backup_name'));
                if (! $path) {
                    return back()->with('error', 'Selected backup file not found.');
                }
                $counts = $this->backups->restoreFromFile($path);
            } else {
                return back()->with('error', 'Select an existing snapshot or upload a .json backup file.');
            }

            $totalRows = array_sum($counts);
            $tableCount = count($counts);

            return back()->with('success', "Backup restored successfully ({$totalRows} rows across {$tableCount} tables).");
        } catch (Throwable $e) {
            return back()->with('error', 'Restore failed: '.$e->getMessage());
        }
    }

    public function deleteBackup(string $filename): RedirectResponse
    {
        if (! $this->backups->deleteBackup($filename)) {
            return back()->with('error', 'Backup file not found.');
        }

        return back()->with('success', "Deleted backup {$filename}.");
    }
}
