<?php

use App\Models\User;
use App\Monitoring\Actions\RecordUserVisit;
use Carbon\CarbonImmutable;

test('a first visit is recorded', function () {
    $user = User::factory()->create();
    $visitedAt = CarbonImmutable::parse('2026-12-17 09:00', 'Asia/Jakarta');

    app(RecordUserVisit::class)->handle($user, $visitedAt);

    expect($user->fresh()->last_visited_at)->toEqual($visitedAt);
});

test('the last visit is recorded at most once per 5 minutes', function (string $nextVisit, string $recorded) {
    $user = User::factory()->create();

    app(RecordUserVisit::class)->handle($user, CarbonImmutable::parse('2026-12-17 09:00', 'Asia/Jakarta'));
    app(RecordUserVisit::class)->handle($user->fresh(), CarbonImmutable::parse($nextVisit, 'Asia/Jakarta'));

    expect($user->fresh()->last_visited_at)->toEqual(CarbonImmutable::parse($recorded, 'Asia/Jakarta'));
})->with([
    'a visit 4m59s later is not recorded' => ['2026-12-17 09:04:59', '2026-12-17 09:00'],
    'a visit 5 minutes later is recorded' => ['2026-12-17 09:05', '2026-12-17 09:05'],
    'an older visit never moves the last visit back' => ['2026-12-17 08:00', '2026-12-17 09:00'],
]);

test('recording a visit leaves the user otherwise untouched', function () {
    $user = User::factory()->create(['updated_at' => CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta')]);

    app(RecordUserVisit::class)->handle($user, CarbonImmutable::parse('2026-12-17 09:00', 'Asia/Jakarta'));

    expect($user->fresh()->updated_at)->toEqual(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta'));
});
