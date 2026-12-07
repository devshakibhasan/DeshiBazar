<?php

namespace App\Support;

/**
 * Centralized RBAC role definitions, module catalog, and default permission matrices for admin staff.
 */
class StaffPermissions
{
    public const STAFF_ROLES = ['admin', 'manager', 'fulfillment', 'content'];

    public const ROLES = [
        'admin' => 'Super Admin',
        'manager' => 'Manager',
        'fulfillment' => 'Fulfillment Staff',
        'content' => 'Content Editor',
    ];

    public const MODULES = [
        'dashboard' => 'Dashboard & Analytics',
        'reports' => 'Analytics & Financial Reports',
        'orders' => 'Orders & Courier Dispatch',
        'payments' => 'Payments, COD & Refunds',
        'shipping' => 'Shipping, Couriers & Labels',
        'fraud' => 'COD Fraud Detection',
        'returns' => 'Returns & Refunds (RMA)',
        'products' => 'Products, Variants & Stock',
        'inventory' => 'Bulk Inventory & Stock Logs',
        'categories' => 'Categories',
        'options' => 'Variant Options Catalog',
        'coupons' => 'Coupons & Discounts',
        'customers' => 'Customers & Wishlists',
        'lost_customers' => 'Lost Customers & Leads',
        'landing_pages' => 'Landing Pages',
        'reviews' => 'Product Reviews',
        'stock_alerts' => 'Back-in-Stock Alerts',
        'settings' => 'Store Settings & Invoices',
        'security' => 'Security, 2FA, Pixels & Backups',
        'staff' => 'Staff, Roles & Activity Log',
    ];

    public const ROLE_DEFAULTS = [
        'admin' => [
            'dashboard', 'reports', 'orders', 'payments', 'shipping', 'fraud', 'returns', 'products', 'inventory',
            'categories', 'options', 'coupons', 'customers', 'lost_customers',
            'landing_pages', 'reviews', 'stock_alerts', 'settings', 'security', 'staff',
        ],
        'manager' => [
            'dashboard', 'reports', 'orders', 'payments', 'shipping', 'fraud', 'returns', 'products', 'inventory',
            'categories', 'options', 'coupons', 'customers', 'lost_customers',
            'landing_pages', 'reviews', 'stock_alerts',
        ],
        'fulfillment' => [
            'dashboard', 'orders', 'payments', 'shipping', 'fraud', 'returns', 'inventory', 'customers', 'lost_customers', 'stock_alerts',
        ],
        'content' => [
            'dashboard', 'products', 'categories', 'options', 'landing_pages', 'reviews',
        ],
    ];

    /**
     * Return default module keys granted to a given staff role.
     *
     * @return list<string>
     */
    public static function defaultsForRole(string $role): array
    {
        return self::ROLE_DEFAULTS[$role] ?? [];
    }

    public static function roleLabel(?string $role): string
    {
        if (! $role) {
            return 'Customer';
        }

        return self::ROLES[$role] ?? ucfirst($role);
    }

    public static function isStaffRole(?string $role): bool
    {
        return $role !== null && in_array($role, self::STAFF_ROLES, true);
    }
}
