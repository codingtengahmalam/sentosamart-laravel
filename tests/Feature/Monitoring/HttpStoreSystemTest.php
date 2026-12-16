<?php

use App\Monitoring\Simulator\Simulator;
use App\Monitoring\StoreSystem\HttpStoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;

/*
| The contract smoke test: the HTTP Store System client reads the simulator's HTTP routes, as
| the app does in production. No network server runs: the HTTP client is faked with a callback
| that hands every request to this app's HTTP kernel through the test's own call() and turns
| the kernel's response back into an HTTP client response. Headers (the Bearer token) and the
| query string travel exactly as they would over the wire.
*/

beforeEach(function () {
    /** 17:00 WIB. */
    $this->asOf = wib('2026-12-15 17:00');

    config(['monitoring.simulator.enabled' => true]);
    givenDemoStores();

    Http::preventStrayRequests();
    Http::fake([
        'sentosamart.test/api/sim/stores/*' => function (ClientRequest $request) {
            $server = collect($request->headers())
                ->mapWithKeys(fn (array $values, string $name): array => ['HTTP_'.strtoupper(str_replace('-', '_', $name)) => implode(', ', $values)])
                ->all();
            $response = $this->call($request->method(), $request->url(), server: $server);

            return Http::response($response->getContent(), $response->getStatusCode(), $response->headers->all());
        },
    ]);
});

/**
 * The HTTP Store System client of a simulated Store, as a Store pointing at this app would use it.
 */
function httpClientOfSimulatedStore(string $code, string $accessToken = 'simulator-demo-token'): HttpStoreSystem
{
    return new HttpStoreSystem("http://sentosamart.test/api/sim/stores/{$code}", $accessToken);
}

it('reads the sale lines the Store System holds', function () {
    $since = $this->asOf->subDay();

    $lines = httpClientOfSimulatedStore('JKT-01')->salesLines($since, $this->asOf);

    expect($lines)->not->toBeEmpty()
        ->and($lines)->toEqual(simulatedStoreSystem('JKT-01')->salesLines($since, $this->asOf));
    expect(collect($lines)->every(fn ($line): bool => $line->time->greaterThan($since) && $line->time->lessThanOrEqualTo($this->asOf)))->toBeTrue();
});

it('reads only the sale lines up to until', function () {
    $since = $this->asOf->subDays(2);
    $until = $this->asOf->subDay();

    $lines = httpClientOfSimulatedStore('JKT-01')->salesLines($since, $this->asOf, $until);

    expect($lines)->toEqual(simulatedStoreSystem('JKT-01')->salesLines($since, $this->asOf, $until));
    expect(collect($lines)->every(fn ($line): bool => $line->time->lessThanOrEqualTo($until)))->toBeTrue();
});

it('reads the daily Net Sales totals', function () {
    $days = httpClientOfSimulatedStore('JKT-01')->dailyTotals('2026-12-13', '2026-12-15', $this->asOf);

    expect(array_column(array_map(fn ($day): array => $day->toArray(), $days), 'businessDay'))->toBe(['2026-12-13', '2026-12-14', '2026-12-15'])
        ->and($days)->toEqual(simulatedStoreSystem('JKT-01')->dailyTotals('2026-12-13', '2026-12-15', $this->asOf));
});

it('reads the current stock per Batch', function () {
    $batches = httpClientOfSimulatedStore('JKT-01')->stock($this->asOf);

    expect($batches)->not->toBeEmpty()
        ->and($batches)->toEqual(simulatedStoreSystem('JKT-01')->stock($this->asOf));
});

it('reads every Member, then only those added or changed since a moment', function () {
    $since = wib('2026-11-01 07:00');

    $all = httpClientOfSimulatedStore('JKT-01')->members(null, $this->asOf);
    $recent = httpClientOfSimulatedStore('JKT-01')->members($since, $this->asOf);

    expect($all)->toEqual(simulatedStoreSystem('JKT-01')->members(null, $this->asOf))
        ->and(count($all))->toBeGreaterThan(150);
    expect($recent)->toEqual(simulatedStoreSystem('JKT-01')->members($since, $this->asOf))
        ->and(count($recent))->toBeGreaterThan(0)->toBeLessThan(count($all));
});

it('fails with the Store System\'s answer when the access token is refused', function () {
    $error = rescue(fn () => httpClientOfSimulatedStore('JKT-01', 'salah')->salesLines($this->asOf->subHour(), $this->asOf), fn ($exception) => $exception, report: false);

    expect($error)->toBeInstanceOf(StoreSystemException::class)
        ->status->toBe(401)
        ->getMessage()->toBe('Sistem toko menjawab 401: Token akses ditolak');
});

it('fails while the Store System does not respond', function () {
    app(Simulator::class)->scenarios()->stopResponding('JKT-01');

    $error = rescue(fn () => httpClientOfSimulatedStore('JKT-01')->stock($this->asOf), fn ($exception) => $exception, report: false);

    expect($error)->toBeInstanceOf(StoreSystemException::class)
        ->status->toBe(503);
});

it('is not served while the simulator is off', function () {
    config(['monitoring.simulator.enabled' => false]);

    $error = rescue(fn () => httpClientOfSimulatedStore('JKT-01')->stock($this->asOf), fn ($exception) => $exception, report: false);

    expect($error)->toBeInstanceOf(StoreSystemException::class)
        ->status->toBe(404);
});
