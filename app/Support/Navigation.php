<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The app's main menu, defined in one place and rendered by `x-nb.sidebar` (Nabita, issue #11).
 *
 * The sidebar only renders items whose route exists, so module screens appear once their routes are registered.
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
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard'],
        ];
    }
}
