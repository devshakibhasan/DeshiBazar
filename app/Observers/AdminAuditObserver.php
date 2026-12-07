<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryLog;
use App\Models\LandingPage;
use App\Models\LostCustomer;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\StockAlert;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\VariantOption;
use App\Models\Wishlist;
use App\Support\StaffPermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Automatically captures staff CRUD operations and field-level before/after diffs into activity_logs.
 */
class AdminAuditObserver
{
    private const IGNORED_FIELDS = [
        'created_at',
        'updated_at',
        'remember_token',
        'password',
        'email_verified_at',
    ];

    public function created(Model $model): void
    {
        $this->record('created', $model, null);
    }

    public function updated(Model $model): void
    {
        $changed = $model->getChanges();
        $diffs = [];

        foreach ($changed as $field => $newValue) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            $oldValue = $model->getOriginal($field);
            if ($this->normalizeDiffVal($oldValue) === $this->normalizeDiffVal($newValue)) {
                continue;
            }

            $diffs[$field] = [
                'from' => $this->normalizeDiffVal($oldValue),
                'to' => $this->normalizeDiffVal($newValue),
            ];
        }

        if ($diffs === [] || array_keys($diffs) === ['views_count']) {
            return;
        }

        if ($model instanceof Product && isset($diffs['stock'])) {
            $prevStock = (int) $model->getOriginal('stock');
            $newStock = (int) $model->stock;
            $delta = $newStock - $prevStock;
            if ($delta !== 0 && Auth::check() && Auth::user()->isAdmin()) {
                InventoryLog::create([
                    'product_id' => $model->id,
                    'user_id' => Auth::id(),
                    'actor_name' => Auth::user()->name,
                    'previous_stock' => $prevStock,
                    'change_amount' => $delta,
                    'new_stock' => $newStock,
                    'reason' => 'Product Updated',
                    'reference' => $model->sku,
                ]);
            }
        }

        $this->record('updated', $model, $diffs);
    }

    public function deleted(Model $model): void
    {
        $this->record('deleted', $model, null);
    }

    /**
     * @param  array<string, array{from: string, to: string}>|null  $diffs
     */
    private function record(string $action, Model $model, ?array $diffs): void
    {
        if ($model instanceof ActivityLog) {
            return;
        }

        $actor = Auth::user();
        if (! $actor instanceof User || ! $actor->isAdmin()) {
            return;
        }

        $req = request();
        if (! app()->runningUnitTests() && ! $req->is('admin*')) {
            return;
        }

        [$module, $label] = $this->resolveModuleAndLabel($model);
        $fieldSummary = $diffs ? ' ('.implode(', ', array_keys($diffs)).')' : '';

        ActivityLog::create([
            'user_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => StaffPermissions::roleLabel($actor->role),
            'module' => $module,
            'action' => $action,
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'subject_label' => mb_substr($label, 0, 200),
            'description' => mb_substr(ucfirst($action).' '.$label.$fieldSummary, 0, 500),
            'changes' => $diffs,
            'ip_address' => $req->ip(),
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveModuleAndLabel(Model $model): array
    {
        return match (true) {
            $model instanceof Order => ['orders', 'Order '.$model->order_number],
            $model instanceof Product => ['products', 'Product: '.$model->name],
            $model instanceof Category => ['categories', 'Category: '.$model->name],
            $model instanceof VariantOption => ['options', 'Option: '.$model->name],
            $model instanceof Coupon => ['coupons', 'Coupon: '.$model->code],
            $model instanceof LostCustomer => ['lost_customers', 'Lead: '.$model->customer_phone],
            $model instanceof LandingPage => ['landing_pages', 'Landing Page: '.$model->title],
            $model instanceof Review => ['reviews', 'Review by '.$model->author_name],
            $model instanceof StockAlert => ['stock_alerts', 'Stock Alert #'.$model->id],
            $model instanceof ReturnRequest => ['returns', 'Return '.$model->rma_number],
            $model instanceof PaymentTransaction => ['payments', 'Transaction '.$model->order_number],
            $model instanceof StoreSetting => ['settings', 'Setting: '.$model->key],
            $model instanceof Wishlist => ['customers', 'Wishlist Item #'.$model->id],
            $model instanceof User => [
                StaffPermissions::isStaffRole($model->role) || StaffPermissions::isStaffRole((string) $model->getOriginal('role'))
                    ? 'staff'
                    : 'customers',
                'User: '.$model->name,
            ],
            default => ['system', class_basename($model).' #'.$model->getKey()],
        };
    }

    private function normalizeDiffVal(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);

            return mb_substr($encoded !== false ? $encoded : '[]', 0, 140);
        }

        return mb_substr((string) $value, 0, 140);
    }
}
