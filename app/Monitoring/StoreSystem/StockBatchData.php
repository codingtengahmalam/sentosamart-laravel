<?php

namespace App\Monitoring\StoreSystem;

/**
 * Current stock of one Batch: one product at one Store sharing an expiry date.
 */
final readonly class StockBatchData
{
    /**
     * @param  string  $expiryDate  Y-m-d
     */
    public function __construct(
        public string $batchNo,
        public string $productCode,
        public int $quantity,
        public string $expiryDate,
    ) {}

    /**
     * Reads a Batch from its contract payload.
     *
     * @throws StoreSystemException when it breaks the contract.
     */
    public static function fromArray(mixed $batch): self
    {
        if (! is_array($batch)
            || ! is_string($batch['batchNo'] ?? null)
            || ! is_string($batch['productCode'] ?? null)
            || ! is_int($batch['quantity'] ?? null) || $batch['quantity'] < 0
            || ! is_string($batch['expiryDate'] ?? null) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $batch['expiryDate']) !== 1) {
            throw StoreSystemException::breaksContract('stok');
        }

        return new self($batch['batchNo'], $batch['productCode'], $batch['quantity'], $batch['expiryDate']);
    }

    /**
     * @return array{batchNo: string, productCode: string, quantity: int, expiryDate: string}
     */
    public function toArray(): array
    {
        return [
            'batchNo' => $this->batchNo,
            'productCode' => $this->productCode,
            'quantity' => $this->quantity,
            'expiryDate' => $this->expiryDate,
        ];
    }
}
