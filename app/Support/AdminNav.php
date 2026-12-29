<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class AdminNav
{
    public static function sections(array $notify = []): array
    {
        $notify = $notify ?: [
            'pending_orders' => 0,
            'unread_messages' => 0,
            'new_users' => 0,
            'new_guests' => 0,
        ];

        return self::visible([
            [
                'items' => [
                    self::link('admin.dashboard', 'admin_sidebar.dashboard', 'bi-grid', Route::is('admin.dashboard'), 'dashboard'),
                    self::link('admin.analytics', 'analytics.title', 'bi-graph-up', Route::is('admin.analytics*'), 'analytics'),
                ],
            ],
            [
                'heading' => 'admin_sidebar.section_operations',
                'items' => [
                    self::link('order.list', 'admin_sidebar.order_list', 'bi-cart3', Route::is('order.*'), 'orders', 'pending_orders', $notify),
                    self::link('admin.contact.list', 'admin_sidebar.messages_list', 'bi-envelope', Route::is('admin.contact.*'), 'messages', 'unread_messages', $notify, null, 'danger'),
                    self::collapse('customers-nav', 'admin_sidebar.customers', 'bi-people', Route::is('users.*') || Route::is('admin.guest.*'), 'customers', [
                        self::child('users.list', 'admin_sidebar.user_list', Route::is('users.*'), 'customers', 'new_users', $notify, 'info', route('users.list').'?new=1'),
                        self::child('admin.guest.list', 'admin_sidebar.guest_list', Route::is('admin.guest.*'), 'customers', 'new_guests', $notify, 'info', route('admin.guest.list').'?new=1'),
                    ]),
                ],
            ],
            [
                'heading' => 'admin_sidebar.section_catalog',
                'items' => [
                    self::collapse('products-nav', 'admin_sidebar.products', 'bi-box-seam', Route::is('products.*'), 'products', [
                        self::child('products.list', 'admin_sidebar.view_products', Route::is('products.list'), 'products'),
                        self::child('products.edit', 'admin_sidebar.add_product', Route::is('products.edit'), 'products', null, [], 'warning', AdminListReturn::addUrl('products.edit', 'products')),
                    ]),
                    self::collapse('categories-nav', 'admin_sidebar.categories', 'bi-tags', Route::is('categories.*'), 'categories', [
                        self::child('categories.list', 'admin_sidebar.view_categories', Route::is('categories.list'), 'categories'),
                        self::child('categories.edit', 'admin_sidebar.add_category', Route::is('categories.edit'), 'categories', null, [], 'warning', AdminListReturn::addUrl('categories.edit', 'categories')),
                    ]),
                    self::collapse('discount-nav', 'admin_sidebar.discount_codes', 'bi-percent', Route::is('discountCodes.*') || Route::is('vouchers.*'), 'discounts', [
                        self::child('discountCodes.list', 'admin_sidebar.view_discount_codes', Route::is('discountCodes.list'), 'discounts'),
                        self::child('discountCodes.edit', 'admin_sidebar.add_discount_code', Route::is('discountCodes.edit'), 'discounts', null, [], 'warning', AdminListReturn::addUrl('discountCodes.edit', 'discountCodes')),
                        self::child('vouchers.list', 'admin_sidebar.vouchers', Route::is('vouchers.*'), 'discounts'),
                        self::child('discountCodes.freeShipping', 'admin_sidebar.free_shipping', Route::is('discountCodes.freeShipping'), 'discounts'),
                    ]),
                ],
            ],
            [
                'heading' => 'admin_sidebar.section_store',
                'items' => [
                    self::link('admin.settings.branding', 'admin_sidebar.branding', 'bi-palette', Route::is('admin.settings.branding'), 'branding'),
                    self::link('admin.settings.shippingPolicy', 'admin_sidebar.shipping_policy', 'bi-truck', Route::is('admin.settings.shippingPolicy'), 'branding'),
                    self::link('admin.homeCards.edit', 'admin_sidebar.home_cards', 'bi-grid-3x2-gap', Route::is('admin.homeCards.*'), 'home_cards'),
                    self::link('admin.homeBrands.edit', 'admin_sidebar.shop_by_brand', 'bi-tags', Route::is('admin.homeBrands.*'), 'home_brands'),
                    self::link('admin.settings.seo', 'seo.title', 'bi-search', Route::is('admin.settings.seo'), 'seo'),
                    self::link('admin.catalogFilters.edit', 'admin_sidebar.catalog_filters', 'bi-funnel', Route::is('admin.catalogFilters.*'), 'catalog_filters'),
                    self::collapse('cities-nav', 'admin_sidebar.cities', 'bi-geo-alt', Route::is('cities.*'), 'cities', [
                        self::child('cities.list', 'admin_sidebar.view_cities', Route::is('cities.list'), 'cities'),
                        self::child('cities.edit', 'admin_sidebar.add_city', Route::is('cities.edit'), 'cities', null, [], 'warning', AdminListReturn::addUrl('cities.edit', 'cities')),
                    ]),
                    self::collapse('types-nav', 'admin_sidebar.types', 'bi-layers', Route::is('type.*'), 'types', [
                        self::child('type.list', 'admin_sidebar.view_types', Route::is('type.list'), 'types'),
                        self::child('type.edit', 'admin_sidebar.add_type', Route::is('type.edit'), 'types', null, [], 'warning', AdminListReturn::addUrl('type.edit', 'types')),
                    ]),
                    self::collapse('seasons-nav', 'admin_sidebar.seasons', 'bi-snow', Route::is('season.*'), 'seasons', [
                        self::child('season.list', 'admin_sidebar.view_seasons', Route::is('season.list'), 'seasons'),
                        self::child('season.edit', 'admin_sidebar.add_season', Route::is('season.edit'), 'seasons', null, [], 'warning', AdminListReturn::addUrl('season.edit', 'seasons')),
                    ]),
                ],
            ],
            [
                'heading' => 'admin_sidebar.section_system',
                'items' => [
                    self::collapse('admins-nav', 'admin_sidebar.admins', 'bi-shield-lock', Route::is('admin.list') || Route::is('admin.create') || Route::is('admin.edit'), 'admins', [
                        self::child('admin.list', 'admin_sidebar.view_admins', Route::is('admin.list'), 'admins'),
                        self::child('admin.create', 'admin_sidebar.add_admin', Route::is('admin.create'), 'admins', null, [], 'warning', AdminListReturn::addUrl('admin.create', 'admins')),
                    ]),
                ],
            ],
        ]);
    }

    protected static function link(
        string $route,
        string $labelKey,
        string $icon,
        bool $active,
        string $permission,
        ?string $badgeKey = null,
        array $notify = [],
        ?string $url = null,
        string $badgeVariant = 'warning'
    ): array {
        return [
            'type' => 'link',
            'route' => $route,
            'label' => $labelKey,
            'icon' => $icon,
            'active' => $active,
            'permission' => $permission,
            'badge' => $badgeKey ? ($notify[$badgeKey] ?? 0) : 0,
            'badge_key' => $badgeKey,
            'badge_variant' => $badgeVariant,
            'url' => $url ?? route($route),
        ];
    }

    protected static function child(
        string $route,
        string $labelKey,
        bool $active,
        string $permission,
        ?string $badgeKey = null,
        array $notify = [],
        string $badgeVariant = 'warning',
        ?string $url = null
    ): array {
        return [
            'route' => $route,
            'label' => $labelKey,
            'active' => $active,
            'permission' => $permission,
            'badge' => $badgeKey ? ($notify[$badgeKey] ?? 0) : 0,
            'badge_key' => $badgeKey,
            'badge_variant' => $badgeVariant,
            'url' => $url ?? route($route),
        ];
    }

    protected static function collapse(
        string $id,
        string $labelKey,
        string $icon,
        bool $open,
        string $permission,
        array $children
    ): array {
        return [
            'type' => 'collapse',
            'id' => $id,
            'label' => $labelKey,
            'icon' => $icon,
            'open' => $open,
            'permission' => $permission,
            'children' => array_values(array_filter($children)),
        ];
    }

    protected static function visible(array $sections): array
    {
        $admin = Auth::guard('admin')->user();
        $visible = [];

        foreach ($sections as $section) {
            $items = [];
            foreach ($section['items'] as $item) {
                if (! AdminAccess::allows($admin, $item['permission'] ?? '')) {
                    continue;
                }

                if ($item['type'] === 'collapse') {
                    $item['children'] = array_values(array_filter(
                        $item['children'],
                        fn ($child) => AdminAccess::allows($admin, $child['permission'] ?? $item['permission'])
                    ));
                    if ($item['children'] === []) {
                        continue;
                    }
                }

                $items[] = $item;
            }

            if ($items === []) {
                continue;
            }

            $section['items'] = $items;
            $visible[] = $section;
        }

        return $visible;
    }

    public static function notificationTotal(array $notify): int
    {
        return (int) ($notify['pending_orders'] ?? 0)
            + (int) ($notify['unread_messages'] ?? 0);
    }
}
