<?php

namespace App\Http\Requests;

use App\Enums\ReportCoverageKind;
use App\Models\Region;
use App\Models\Store;
use App\Monitoring\Reads\ReportCoverage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The query string of a PDF Report download: `coverage` (all_stores, region or store), its
 * `region` or `store`, and the range `from`/`to` (Y-m-d). Any Region or Store may be chosen,
 * Deactivated ones included (ADR 0007). The range's length is checked by the Report-data
 * builder; who may download by the route (`can:download-reports`).
 */
class DownloadReportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::reportRules();
    }

    /**
     * The rules of a Report's Coverage and range, shared with the Laporan page.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function reportRules(): array
    {
        return [
            'coverage' => ['required', Rule::enum(ReportCoverageKind::class)],
            'region' => ['nullable', 'required_if:coverage,'.ReportCoverageKind::Region->value, 'integer', Rule::exists('regions', 'id')],
            'store' => ['nullable', 'required_if:coverage,'.ReportCoverageKind::Store->value, 'integer', Rule::exists('stores', 'id')],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::reportMessages();
    }

    /**
     * @return array<string, string>
     */
    public static function reportMessages(): array
    {
        return [
            'coverage.required' => 'Pilih cakupan laporan.',
            'coverage.enum' => 'Pilih cakupan laporan.',
            'region.required_if' => 'Pilih wilayah.',
            'region.integer' => 'Pilih wilayah.',
            'region.exists' => 'Wilayah tidak ditemukan.',
            'store.required_if' => 'Pilih toko.',
            'store.integer' => 'Pilih toko.',
            'store.exists' => 'Toko tidak ditemukan.',
            'from.required' => 'Isi tanggal dari dan sampai.',
            'from.date_format' => 'Isi tanggal dari dan sampai.',
            'to.required' => 'Isi tanggal dari dan sampai.',
            'to.date_format' => 'Isi tanggal dari dan sampai.',
        ];
    }

    /**
     * The Report Coverage of the validated input.
     */
    public function coverage(): ReportCoverage
    {
        return match (ReportCoverageKind::from($this->validated('coverage'))) {
            ReportCoverageKind::AllStores => ReportCoverage::allStores(),
            ReportCoverageKind::Region => ReportCoverage::region(Region::query()->whereKey($this->validated('region'))->firstOrFail()),
            ReportCoverageKind::Store => ReportCoverage::store(Store::query()->whereKey($this->validated('store'))->firstOrFail()),
        };
    }
}
