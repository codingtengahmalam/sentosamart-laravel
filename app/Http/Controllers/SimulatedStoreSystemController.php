<?php

namespace App\Http\Controllers;

use App\Monitoring\Simulator\Simulator;
use App\Monitoring\StoreSystem\DailyNetSalesData;
use App\Monitoring\StoreSystem\MemberData;
use App\Monitoring\StoreSystem\SaleLineData;
use App\Monitoring\StoreSystem\StockBatchData;
use App\Monitoring\StoreSystem\StoreSystem;
use App\Monitoring\StoreSystem\StoreSystemException;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

/**
 * Serves the Store System contract (see App\Monitoring\StoreSystem\StoreSystem) of every
 * simulated Store at /api/sim/stores/{storeCode}/..., checking the Bearer access token.
 */
class SimulatedStoreSystemController extends Controller
{
    public function __construct(private readonly Simulator $simulator) {}

    public function sales(Request $request, string $storeCode): JsonResponse
    {
        return $this->answer($request, $storeCode, function (StoreSystem $storeSystem, CarbonImmutable $asOf) use ($request): array {
            $since = self::instant($request->query('since')) ?? throw new InvalidArgumentException('since is required (ISO 8601)');
            $until = self::instant($request->query('until'));

            return ['lines' => array_map(
                fn (SaleLineData $line): array => $line->toArray(),
                $storeSystem->salesLines($since, $asOf, $until),
            )];
        });
    }

    public function dailyTotals(Request $request, string $storeCode): JsonResponse
    {
        return $this->answer($request, $storeCode, function (StoreSystem $storeSystem, CarbonImmutable $asOf) use ($request): array {
            $from = $request->query('from');
            $to = $request->query('to');

            if (! self::isDay($from) || ! self::isDay($to)) {
                throw new InvalidArgumentException('from and to are required (YYYY-MM-DD)');
            }

            return ['days' => array_map(
                fn (DailyNetSalesData $day): array => $day->toArray(),
                $storeSystem->dailyTotals($from, $to, $asOf),
            )];
        });
    }

    public function stock(Request $request, string $storeCode): JsonResponse
    {
        return $this->answer($request, $storeCode, fn (StoreSystem $storeSystem, CarbonImmutable $asOf): array => [
            'batches' => array_map(fn (StockBatchData $batch): array => $batch->toArray(), $storeSystem->stock($asOf)),
        ]);
    }

    public function members(Request $request, string $storeCode): JsonResponse
    {
        return $this->answer($request, $storeCode, function (StoreSystem $storeSystem, CarbonImmutable $asOf) use ($request): array {
            $since = self::instant($request->query('since'));

            if ($request->filled('since') && $since === null) {
                throw new InvalidArgumentException('since must be ISO 8601');
            }

            return ['members' => array_map(
                fn (MemberData $member): array => $member->toArray(),
                $storeSystem->members($since, $asOf),
            )];
        });
    }

    /**
     * @param  Closure(StoreSystem, CarbonImmutable): array<string, mixed>  $read
     */
    private function answer(Request $request, string $storeCode, Closure $read): JsonResponse
    {
        try {
            $asOf = self::instant($request->query('asOf')) ?? throw new InvalidArgumentException('asOf is required (ISO 8601)');

            return response()->json($read($this->simulator->storeSystem($storeCode, (string) $request->bearerToken()), $asOf));
        } catch (InvalidArgumentException $exception) {
            return response()->json(['error' => $exception->getMessage()], 400);
        } catch (StoreSystemException $exception) {
            return response()->json(['error' => $exception->getMessage()], $exception->status ?? 503);
        }
    }

    private static function instant(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private static function isDay(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
