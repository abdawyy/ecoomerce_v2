<?php

namespace App\Support;

use App\Models\admin;
use App\Models\Role;

class AdminAccess
{
    public const SUPER = 'super_admin';

    public const OPERATIONS = 'operations';

    public const OPEN_ROUTES = [
        'admin.logout',
        'admin.notifications.counts',
        'admin.notifications.feed',
    ];

    public const SECTIONS = [
        'dashboard',
        'analytics',
        'orders',
        'messages',
        'messages_delete',
        'customers',
        'products',
        'categories',
        'discounts',
        'branding',
        'home_cards',
        'home_brands',
        'seo',
        'guides',
        'catalog_filters',
        'cities',
        'types',
        'seasons',
        'admins',
    ];

    public const OPERATIONS_SECTIONS = [
        'orders',
        'messages',
        'customers',
        'products',
    ];

    public const HOME_ROUTES = [
        'dashboard' => 'admin.dashboard',
        'analytics' => 'admin.analytics',
        'orders' => 'order.list',
        'messages' => 'admin.contact.list',
        'customers' => 'users.list',
        'products' => 'products.list',
        'categories' => 'categories.list',
        'discounts' => 'discountCodes.list',
        'branding' => 'admin.settings.branding',
        'home_cards' => 'admin.homeCards.edit',
        'home_brands' => 'admin.homeBrands.edit',
        'seo' => 'admin.settings.seo',
        'guides' => 'guides.admin.edit',
        'catalog_filters' => 'admin.catalogFilters.edit',
        'cities' => 'cities.list',
        'types' => 'type.list',
        'seasons' => 'season.list',
        'admins' => 'admin.list',
    ];

    public static function permissionForRoute(?string $routeName): ?string
    {
        if ($routeName === null || in_array($routeName, self::OPEN_ROUTES, true)) {
            return null;
        }

        foreach (self::routeMap() as $permission => $routes) {
            if (in_array($routeName, $routes, true)) {
                return $permission;
            }
        }

        return null;
    }

    public static function allows(?admin $admin, string $permission): bool
    {
        return $admin?->allows($permission) ?? false;
    }

    public static function homeRouteName(?admin $admin): ?string
    {
        foreach (self::HOME_ROUTES as $permission => $routeName) {
            if (self::allows($admin, $permission)) {
                return $routeName;
            }
        }

        return null;
    }

    public static function roleId(string $key): int
    {
        $id = Role::query()->where('key', $key)->value('id');
        if (! $id) {
            throw new \RuntimeException('Missing admin role: '.$key);
        }

        return (int) $id;
    }

    public static function routeMap(): array
    {
        return [
            'dashboard' => [
                'admin.dashboard',
                'admin.dashboard.stats',
            ],
            'analytics' => [
                'admin.analytics',
                'admin.analytics.live',
                'admin.analytics.export',
                'admin.analytics.product',
            ],
            'orders' => [
                'order.list',
                'order.show',
                'order.invoice',
                'order.changeStatus',
            ],
            'messages' => [
                'admin.contact.list',
                'admin.contact.show',
            ],
            'messages_delete' => [
                'admin.contact.delete',
                'admin.contact.deleteAll',
            ],
            'customers' => [
                'users.list',
                'user.show',
                'admin.users.toggleStatus',
                'admin.guest.list',
                'admin.guest.show',
            ],
            'products' => [
                'products.list',
                'products.edit',
                'products.delete',
                'image.delete',
                'admin.products.toggleStatus',
                'admin.products.toggleHighestStatus',
                'admin.products.toggleStripStatus',
                'admin.products.clearHighest',
                'admin.reviews.byProduct',
                'admin.reviews.toggleStatus',
            ],
            'categories' => [
                'categories.list',
                'categories.edit',
                'categories.delete',
                'admin.categories.toggleStatus',
            ],
            'discounts' => [
                'discountCodes.list',
                'discountCodes.edit',
                'discountCodes.delete',
                'admin.discountCodes.toggleStatus',
                'discountCodes.freeShipping',
                'discountCodes.freeShipping.update',
                'vouchers.list',
                'vouchers.edit',
                'vouchers.toggle',
            ],
            'branding' => [
                'admin.settings.branding',
                'admin.settings.branding.update',
                'admin.settings.pdf.preview',
                'admin.settings.shippingPolicy',
                'admin.settings.shippingPolicy.update',
            ],
            'home_cards' => [
                'admin.homeCards.edit',
                'admin.homeCards.update',
            ],
            'home_brands' => [
                'admin.homeBrands.edit',
                'admin.homeBrands.update',
            ],
            'seo' => [
                'admin.settings.seo',
                'admin.settings.seo.update',
            ],
            'guides' => [
                'guides.admin.manual',
                'guides.admin.sample.preview',
                'guides.admin.preview',
                'guides.admin.edit',
                'guides.admin.delete',
                'guides.admin.toggleStatus',
            ],
            'catalog_filters' => [
                'admin.catalogFilters.edit',
                'admin.catalogFilters.update',
            ],
            'cities' => [
                'cities.list',
                'cities.edit',
                'admin.cities.toggleStatus',
            ],
            'types' => [
                'type.list',
                'type.edit',
                'type.delete',
                'admin.type.toggleStatus',
            ],
            'seasons' => [
                'season.list',
                'season.edit',
                'season.delete',
                'admin.season.toggleStatus',
            ],
            'admins' => [
                'admin.list',
                'admin.create',
                'admin.edit',
                'admin.delete',
                'admin.toggleStatus',
            ],
        ];
    }
}
