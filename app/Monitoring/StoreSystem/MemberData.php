<?php

namespace App\Monitoring\StoreSystem;

/**
 * A Member registered at the Store that sends it (their Home Store). A Member's last purchase
 * is not sent: monitoring derives it from Member Sales at any Store.
 */
final readonly class MemberData
{
    /**
     * @param  string  $joinDate  Y-m-d
     */
    public function __construct(
        public string $cardNo,
        public string $name,
        public string $phone,
        public string $joinDate,
        public string $homeStoreCode,
    ) {}

    /**
     * Reads a Member from its contract payload.
     *
     * @throws StoreSystemException when it breaks the contract.
     */
    public static function fromArray(mixed $member): self
    {
        if (! is_array($member)
            || ! is_string($member['cardNo'] ?? null)
            || ! is_string($member['name'] ?? null)
            || ! is_string($member['phone'] ?? null)
            || ! is_string($member['joinDate'] ?? null) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $member['joinDate']) !== 1
            || ! is_string($member['homeStoreCode'] ?? null)) {
            throw StoreSystemException::breaksContract('member');
        }

        return new self($member['cardNo'], $member['name'], $member['phone'], $member['joinDate'], $member['homeStoreCode']);
    }

    /**
     * @return array{cardNo: string, name: string, phone: string, joinDate: string, homeStoreCode: string}
     */
    public function toArray(): array
    {
        return [
            'cardNo' => $this->cardNo,
            'name' => $this->name,
            'phone' => $this->phone,
            'joinDate' => $this->joinDate,
            'homeStoreCode' => $this->homeStoreCode,
        ];
    }
}
