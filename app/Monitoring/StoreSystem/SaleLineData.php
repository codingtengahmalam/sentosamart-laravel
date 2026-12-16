<?php

namespace App\Monitoring\StoreSystem;

use App\Enums\SaleLineType;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * One line of a transaction, identified by Store + transaction number + line number.
 */
final readonly class SaleLineData
{
    /**
     * @param  int  $quantity  Negative for returns and voids.
     * @param  int  $netAmount  Whole Rupiah, including PPN, after discounts. Negative for returns and voids.
     */
    public function __construct(
        public string $transactionNo,
        public int $lineNo,
        public CarbonImmutable $time,
        public SaleLineType $type,
        public string $productCode,
        public int $quantity,
        public int $netAmount,
        public ?string $memberCardNo,
    ) {}

    /**
     * Reads a line from its contract payload.
     *
     * @throws StoreSystemException when it breaks the contract.
     */
    public static function fromArray(mixed $line): self
    {
        if (! is_array($line)
            || ! is_string($line['transactionNo'] ?? null)
            || ! is_int($line['lineNo'] ?? null)
            || ! is_string($line['time'] ?? null)
            || ! is_string($line['type'] ?? null) || SaleLineType::tryFrom($line['type']) === null
            || ! is_string($line['productCode'] ?? null)
            || ! is_int($line['quantity'] ?? null)
            || ! is_int($line['netAmount'] ?? null)
            || (($line['memberCardNo'] ?? null) !== null && ! is_string($line['memberCardNo']))) {
            throw StoreSystemException::breaksContract('penjualan');
        }

        try {
            $time = CarbonImmutable::parse($line['time'])->setTimezone(BusinessDay::TIMEZONE);
        } catch (Throwable) {
            throw StoreSystemException::breaksContract('penjualan');
        }

        return new self(
            transactionNo: $line['transactionNo'],
            lineNo: $line['lineNo'],
            time: $time,
            type: SaleLineType::from($line['type']),
            productCode: $line['productCode'],
            quantity: $line['quantity'],
            netAmount: $line['netAmount'],
            memberCardNo: $line['memberCardNo'] ?? null,
        );
    }

    /**
     * The line's contract payload.
     *
     * @return array{transactionNo: string, lineNo: int, time: string, type: string, productCode: string, quantity: int, netAmount: int, memberCardNo: string|null}
     */
    public function toArray(): array
    {
        return [
            'transactionNo' => $this->transactionNo,
            'lineNo' => $this->lineNo,
            'time' => $this->time->utc()->toIso8601ZuluString(),
            'type' => $this->type->value,
            'productCode' => $this->productCode,
            'quantity' => $this->quantity,
            'netAmount' => $this->netAmount,
            'memberCardNo' => $this->memberCardNo,
        ];
    }
}
