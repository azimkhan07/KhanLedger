<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Admin;
use App\Models\User;

class Access
{
    public const MODULES = [
        'dashboard' => 'Dashboard',
        'customers' => 'Customers',
        'sales_orders' => 'Sales Orders',
        'inventory' => 'Inventory',
        'returns' => 'Returns',
        'accounting' => 'Accounting',
        'invoices' => 'Invoices',
        'payments' => 'Payments',
        'notifications' => 'Notifications',
        'settings' => 'Settings',
        'users' => 'User Management',
    ];

    public static function defaults(): array
    {
        $defaults = [];
        foreach (array_keys(self::MODULES) as $module) {
            $defaults[$module] = true;
        }
        return $defaults;
    }

    public static function globalModules(): array
    {
        $saved = AppSetting::getValue('module_visibility', []);
        if (!is_array($saved)) {
            $saved = [];
        }
        return array_merge(self::defaults(), array_intersect_key($saved, self::defaults()));
    }

    public static function can(User|Admin $user, string $module): bool
    {
        if (($user->status ?? 'active') !== 'active') {
            return false;
        }
        if (!array_key_exists($module, self::MODULES)) {
            return true;
        }

        // Super admin is platform owner: settings/users/dashboard only (no client business data).
        if ($user->isSuperAdmin()) {
            return in_array($module, ['dashboard', 'settings', 'users', 'notifications'], true);
        }

        $global = self::globalModules();
        if (($global[$module] ?? true) === false) {
            return false;
        }
        $perms = is_array($user->permissions) ? $user->permissions : [];
        if (array_key_exists($module, $perms)) {
            return (bool) $perms[$module];
        }
        return (bool) ($global[$module] ?? true);
    }
}
