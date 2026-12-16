<?php

namespace App\Monitoring\StoreSystem;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Store System contract over HTTP: GET requests to the Store's Store System address with
 * its access token as a Bearer token and the Reference Time as `asOf`.
 */
class HttpStoreSystem implements StoreSystem
{
    /**
     * @param  string  $baseUrl  The Store's Store System address, e.g. https://…/api/sim/stores/JKT-01.
     * @param  int  $timeoutSeconds  How long to wait for an answer.
     */
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $accessToken,
        private readonly int $timeoutSeconds = 30,
    ) {}

    public function salesLines(CarbonImmutable $since, CarbonImmutable $asOf, ?CarbonImmutable $until = null): array
    {
        $body = $this->get('/sales', [
            'since' => self::instant($since),
            'until' => self::instant($until ?? $asOf),
            'asOf' => self::instant($asOf),
        ]);

        return array_map(SaleLineData::fromArray(...), self::listIn($body, 'lines', 'penjualan'));
    }

    public function dailyTotals(string $from, string $to, CarbonImmutable $asOf): array
    {
        $body = $this->get('/sales/daily', ['from' => $from, 'to' => $to, 'asOf' => self::instant($asOf)]);

        return array_map(DailyNetSalesData::fromArray(...), self::listIn($body, 'days', 'total harian'));
    }

    public function stock(CarbonImmutable $asOf): array
    {
        $body = $this->get('/stock', ['asOf' => self::instant($asOf)]);

        return array_map(StockBatchData::fromArray(...), self::listIn($body, 'batches', 'stok'));
    }

    public function members(?CarbonImmutable $since, CarbonImmutable $asOf): array
    {
        $query = ['asOf' => self::instant($asOf)];

        if ($since !== null) {
            $query['since'] = self::instant($since);
        }

        $body = $this->get('/members', $query);

        return array_map(MemberData::fromArray(...), self::listIn($body, 'members', 'member'));
    }

    /**
     * @param  array<string, string>  $query
     *
     * @throws StoreSystemException
     */
    private function get(string $path, array $query): mixed
    {
        try {
            $response = Http::withToken($this->accessToken)
                ->acceptJson()
                ->timeout($this->timeoutSeconds)
                ->get(rtrim($this->baseUrl, '/').$path, $query);
        } catch (ConnectionException $exception) {
            $reason = Str::contains($exception->getMessage(), ['timed out', 'Timeout'], ignoreCase: true)
                ? 'tidak merespons'
                : 'tidak bisa dihubungi';

            throw new StoreSystemException("Sistem toko {$reason}", previous: $exception);
        }

        if ($response->failed()) {
            throw new StoreSystemException(self::failureMessage($response), $response->status());
        }

        $body = json_decode($response->body(), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new StoreSystemException('Jawaban sistem toko bukan JSON');
        }

        return $body;
    }

    private static function failureMessage(Response $response): string
    {
        $error = $response->json('error');
        $detail = is_string($error) ? $error : Str::limit(trim($response->body()), 200);

        return "Sistem toko menjawab {$response->status()}".($detail === '' ? '' : ": {$detail}");
    }

    /**
     * @return list<mixed>
     *
     * @throws StoreSystemException
     */
    private static function listIn(mixed $body, string $key, string $what): array
    {
        $list = is_array($body) ? ($body[$key] ?? null) : null;

        if (! is_array($list) || ! array_is_list($list)) {
            throw StoreSystemException::breaksContract($what);
        }

        return $list;
    }

    private static function instant(CarbonImmutable $instant): string
    {
        return $instant->utc()->toIso8601ZuluString();
    }
}
