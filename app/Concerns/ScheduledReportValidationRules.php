<?php

namespace App\Concerns;

use App\Enums\ReportCoverageKind;
use App\Enums\ReportFrequency;
use App\Enums\StoreStatus;
use App\Models\Region;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * A Scheduled Report has a name, a frequency, a Report Coverage (every Store, one Region or
 * one Store that is still monitored) and at least one recipient among the active users.
 */
trait ScheduledReportValidationRules
{
    /**
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    protected function scheduledReportRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'frequency' => ['required', Rule::enum(ReportFrequency::class)],
            'coverage_kind' => ['required', Rule::enum(ReportCoverageKind::class)],
            'region_id' => [
                'nullable',
                'integer',
                'required_if:coverage_kind,'.ReportCoverageKind::Region->value,
                'prohibited_unless:coverage_kind,'.ReportCoverageKind::Region->value,
                Rule::exists(Region::class, 'id'),
            ],
            'store_id' => [
                'nullable',
                'integer',
                'required_if:coverage_kind,'.ReportCoverageKind::Store->value,
                'prohibited_unless:coverage_kind,'.ReportCoverageKind::Store->value,
                Rule::exists(Store::class, 'id')->whereNot('status', StoreStatus::Deactivated->value),
            ],
            'recipient_ids' => ['required', 'array', 'min:1'],
            'recipient_ids.*' => ['integer', 'distinct', Rule::exists(User::class, 'id')->whereNull('disabled_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function scheduledReportMessages(): array
    {
        return [
            'name.required' => 'Isi nama laporan.',
            'name.max' => 'Nama laporan paling panjang 100 huruf.',
            'frequency.*' => 'Pilih frekuensi.',
            'coverage_kind.*' => 'Pilih cakupan.',
            'region_id.required_if' => 'Pilih wilayah.',
            'region_id.exists' => 'Wilayah tidak ditemukan.',
            'store_id.required_if' => 'Pilih toko.',
            'store_id.exists' => 'Toko tidak ditemukan atau sudah nonaktif.',
            'recipient_ids.required' => 'Pilih minimal satu penerima.',
            'recipient_ids.min' => 'Pilih minimal satu penerima.',
            'recipient_ids.*.exists' => 'Penerima harus pengguna yang masih aktif.',
            'recipient_ids.*.distinct' => 'Penerima dipilih dua kali.',
        ];
    }
}
