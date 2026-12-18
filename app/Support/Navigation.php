<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;

/**
 * The app's main menu, defined in one place and rendered by `x-nb.sidebar` (Nabita, issue #11).
 *
 * The sidebar only renders items whose route exists, so module screens appear once their routes are registered.
 * The order follows the Nabita sidebar (screen 16, without Katalog produk); each item is shown only to the
 * Roles whose Gate allows it (spec #15).
 *
 * @phpstan-type MenuItem array{
 *     label: string,
 *     icon?: string,
 *     route?: string,
 *     href?: string,
 *     active?: string|bool,
 *     count?: int|string|null,
 *     visible?: Closure(?Authenticatable): bool,
 *     open?: bool,
 *     children?: list<array<string, mixed>>,
 * }
 */
final class Navigation
{
    /**
     * The main menu.
     *
     * Each item has a `label` and either a `route` name, an `href` or `children` (a collapsible group).
     * Optional keys: `icon` (an `x-nb.icon` name), `active` (a route pattern, or a bool to force the state),
     * `count` (a pill), `visible` (a rule that receives the signed-in user) and `open` (a group's initial state).
     *
     * @return list<MenuItem>
     */
    public static function main(): array
    {
        return [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'admin.home', 'visible' => self::can('view-admin-home')],
            ['label' => 'Monitoring', 'icon' => 'chart-line', 'children' => [
                ['label' => 'Ringkasan', 'route' => 'dashboard', 'visible' => self::can('view-monitoring')],
                ['label' => 'Penjualan', 'route' => 'sales.index', 'active' => 'sales.*', 'visible' => self::can('view-monitoring')],
                ['label' => 'Stok', 'route' => 'stock.index', 'active' => 'stock.*', 'visible' => self::can('view-monitoring')],
                ['label' => 'Member card', 'route' => 'members.index', 'active' => 'members.*', 'visible' => self::can('view-monitoring')],
                ['label' => 'Laporan', 'route' => 'reports.index', 'active' => 'reports.*', 'visible' => self::can('download-reports')],
                ['label' => 'Jadwal laporan', 'route' => 'scheduled-reports.index', 'active' => 'scheduled-reports.*', 'visible' => self::can('manage-scheduled-reports')],
                ['label' => 'Riwayat pengiriman', 'route' => 'report-deliveries.index', 'active' => 'report-deliveries.*', 'visible' => self::can('view-report-deliveries')],
                ['label' => 'Alert', 'route' => 'alerts.index', 'active' => 'alerts.*', 'visible' => self::can('view-monitoring')],
                ['label' => 'Status data toko', 'route' => 'data-status.index', 'active' => 'data-status.*', 'visible' => self::can('view-monitoring')],
            ]],
            ['label' => 'Master data', 'icon' => 'database', 'children' => [
                ['label' => 'Toko dan wilayah', 'route' => 'admin.locations', 'visible' => self::can('manage-locations')],
            ]],
            ['label' => 'Pengguna', 'icon' => 'user', 'route' => 'admin.users', 'visible' => self::can('manage-users')],
            ['label' => 'Kontrol demo', 'icon' => 'settings', 'route' => 'control.index', 'active' => 'control.*', 'visible' => self::can('use-control-page')],
        ];
    }

    /**
     * A visibility rule: the signed-in user has the ability (a Gate from AppServiceProvider).
     *
     * @return Closure(?Authenticatable): bool
     */
    private static function can(string $ability): Closure
    {
        return fn (?Authenticatable $user): bool => $user !== null && Gate::forUser($user)->allows($ability);
    }
}
