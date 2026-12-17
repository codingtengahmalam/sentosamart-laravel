<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The roles table of spec #15: every Role uses dashboards, drill-downs, PDF Reports and
 * exports; only the Admin manages users, Regions and Stores and uses Kontrol demo; only the
 * BI Lead manages Scheduled Reports and reads the Report Delivery history.
 *
 * @var array<string, list<Role>>
 */
const ROLES_ALLOWED_PER_ABILITY = [
    'manage-users' => [Role::Admin],
    'manage-locations' => [Role::Admin],
    'use-control-page' => [Role::Admin],
    'manage-scheduled-reports' => [Role::BiLead],
    'view-report-deliveries' => [Role::BiLead],
    'view-monitoring' => [Role::Admin, Role::BiLead, Role::BiAnalyst, Role::RegionalManager, Role::StoreManager],
    'export' => [Role::Admin, Role::BiLead, Role::BiAnalyst, Role::RegionalManager, Role::StoreManager],
    'download-reports' => [Role::Admin, Role::BiLead, Role::BiAnalyst, Role::RegionalManager, Role::StoreManager],
];

dataset('every role and ability', function (): array {
    $cases = [];

    foreach (ROLES_ALLOWED_PER_ABILITY as $ability => $allowedRoles) {
        foreach (Role::cases() as $role) {
            $allowed = in_array($role, $allowedRoles, true);
            $cases["{$role->name} ".($allowed ? 'may' : 'may not')." {$ability}"] = [$role, $ability, $allowed];
        }
    }

    return $cases;
});

test('each role is allowed exactly the abilities of the roles table', function (Role $role, string $ability, bool $allowed) {
    $user = User::factory()->withRole($role)->create();

    expect(Gate::forUser($user)->allows($ability))->toBe($allowed);
})->with('every role and ability');

test('a disabled user is refused every ability, even an admin', function () {
    $admin = User::factory()->admin()->disabled()->create();

    foreach (array_keys(ROLES_ALLOWED_PER_ABILITY) as $ability) {
        expect(Gate::forUser($admin)->allows($ability))->toBeFalse();
    }
});

test('a guest is refused every ability', function () {
    foreach (array_keys(ROLES_ALLOWED_PER_ABILITY) as $ability) {
        expect(Gate::allows($ability))->toBeFalse();
    }
});
