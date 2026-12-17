<?php

use App\Enums\AlertKind;
use App\Enums\ExportFormat;
use App\Enums\ReportCoverageKind;
use App\Enums\SaleLineType;
use App\Enums\StoreDataStatus;
use App\Models\Alert;
use App\Models\Region;
use App\Models\ReportDelivery;
use App\Models\Store;
use App\Models\User;
use App\Monitoring\Actions\CheckLateStores;
use App\Monitoring\Actions\ClearOutOfStock;
use App\Monitoring\Actions\ForceOutOfStock;
use App\Monitoring\Actions\PullMembers;
use App\Monitoring\Actions\PullSales;
use App\Monitoring\Actions\PullStock;
use App\Monitoring\Actions\RaiseAlert;
use App\Monitoring\Actions\StopResponding;
use App\Monitoring\Exports\AlertHistoryExport;
use App\Monitoring\Exports\CsvWriter;
use App\Monitoring\Exports\DataStatusExport;
use App\Monitoring\Exports\ExpiringSoonExport;
use App\Monitoring\Exports\ExportAvailability;
use App\Monitoring\Exports\InactiveMembersExport;
use App\Monitoring\Exports\MembersByHomeStoreExport;
use App\Monitoring\Exports\MemberShareExport;
use App\Monitoring\Exports\ReportDeliveryHistoryExport;
use App\Monitoring\Exports\SalesByProductExport;
use App\Monitoring\Exports\SalesByRegionExport;
use App\Monitoring\Exports\SalesByStoreExport;
use App\Monitoring\Exports\StockLevelsExport;
use App\Monitoring\Exports\StockoutsPerMonthExport;
use App\Monitoring\Exports\TableExport;
use App\Monitoring\Reads\AlertHistory;
use App\Monitoring\Reads\DataStatus;
use App\Monitoring\Reads\ExpiringSoon;
use App\Monitoring\Reads\InactiveMembers;
use App\Monitoring\Reads\MembersByHomeStore;
use App\Monitoring\Reads\MemberShare;
use App\Monitoring\Reads\ReportDeliveryHistory;
use App\Monitoring\Reads\SalesByProduct;
use App\Monitoring\Reads\SalesByRegion;
use App\Monitoring\Reads\SalesByStore;
use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Reads\StockLevels;
use App\Monitoring\Reads\StockoutsPerMonth;
use App\Monitoring\Reads\StoreStockLevels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/*
| Each export writes exactly the rows of its table read for the same filters, in the same
| order. The Stores are pulled from the simulator (sales, stock) or from scripted Store
| Systems (Members) at Tuesday 15 December 2026.
*/
beforeEach(function () {
    Mail::fake();
    givenDemoStores();
    $this->referenceTime = wib('2026-12-15 14:30');
    $this->jabodetabek = Region::query()->where('name', 'Jabodetabek')->sole();
    /** The rows an export writes, as its read's row objects. */
    $this->rowsOf = fn (TableExport $export): array => $export->rows()->all();
    /** An xlsx export written and read back. */
    $this->xlsx = function (TableExport $export): Spreadsheet {
        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        file_put_contents($path, Excel::raw($export, ExcelWriter::XLSX));

        return IOFactory::load($path);
    };
});

describe('sales', function () {
    beforeEach(function () {
        config(['monitoring.pulls.sales_history_days' => 7]);

        foreach (['JKT-01', 'JKT-02', 'JBR-01'] as $code) {
            app(PullSales::class)->handle(demoStore($code), $this->referenceTime);
        }

        app(PullStock::class)->handle(demoStore('JKT-01'), $this->referenceTime);
        $this->period = SalesPeriod::between('2026-12-09', '2026-12-15', $this->referenceTime);
    });

    it('writes the rows of sales by Region, by Store and by product', function () {
        $jkt01 = demoStore('JKT-01')->id;

        expect(($this->rowsOf)(new SalesByRegionExport($this->period)))
            ->toEqual(app(SalesByRegion::class)->handle($this->period))
            ->not->toBeEmpty();
        expect(($this->rowsOf)(new SalesByStoreExport($this->period, regionId: $this->jabodetabek->id)))
            ->toEqual(app(SalesByStore::class)->handle($this->period, $this->jabodetabek->id))
            ->toHaveCount(3);
        expect(($this->rowsOf)(new SalesByProductExport($this->period, storeId: $jkt01)))
            ->toEqual(app(SalesByProduct::class)->handle($this->period, storeId: $jkt01))
            ->not->toBeEmpty();
        expect(($this->rowsOf)(new SalesByProductExport(SalesPeriod::today($this->referenceTime))))
            ->toEqual(app(SalesByProduct::class)->handle(SalesPeriod::today($this->referenceTime)));
    });

    it('writes Rupiah as numbers in a Rupiah format, in the read\'s order', function () {
        $export = new SalesByStoreExport($this->period);
        $rows = app(SalesByStore::class)->handle($this->period);
        $sheet = ($this->xlsx)($export)->getActiveSheet();
        $headings = $sheet->rangeToArray('A1:'.$sheet->getHighestColumn().'1')[0];
        $netSales = chr(ord('A') + array_search('Penjualan (Rp)', $headings, true));
        $storeCode = chr(ord('A') + array_search('Kode toko', $headings, true));

        expect($sheet->getHighestRow())->toBe(count($rows) + 1);

        foreach ($rows as $index => $row) {
            $cell = $sheet->getCell($netSales.($index + 2));

            expect($cell->getDataType())->toBe(DataType::TYPE_NUMERIC)
                ->and($cell->getValue())->toEqual($row->figures->netSales)
                ->and($cell->getStyle()->getNumberFormat()->getFormatCode())->toBe('"Rp" #,##0')
                ->and($sheet->getCell($storeCode.($index + 2))->getValue())->toBe($row->code);
        }
    });

    it('names the file after the table, its filter and its dates', function () {
        expect((new SalesByStoreExport($this->period, regionId: $this->jabodetabek->id))->fileName(ExportFormat::Xlsx))
            ->toBe('penjualan-per-toko-jabodetabek-2026-12-09_2026-12-15.xlsx');
        expect((new SalesByRegionExport(SalesPeriod::today($this->referenceTime)))->fileName(ExportFormat::Csv))
            ->toBe('penjualan-per-wilayah-2026-12-15_2026-12-15.csv');
    });
});

describe('stock', function () {
    beforeEach(function () {
        $this->product = productOnShelf('JKT-01', wib('2026-11-30 10:00'));
        app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-11-30 10:00'));
        app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $this->product);
        app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-11-30 21:00'));
        app(ClearOutOfStock::class)->handle(demoStore('JKT-01'), $this->product);
        app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-12-15 10:00'));
        app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $this->product);
        app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-12-15 11:00'));
        app(PullStock::class)->handle(demoStore('JBR-01'), wib('2026-12-15 10:00'));
    });

    it('writes the rows of stock levels, every Store\'s Carried Products in turn', function () {
        $levels = app(StockLevels::class)->handle();
        $rows = ($this->rowsOf)(new StockLevelsExport);

        expect($rows)->toEqual(collect($levels)->flatMap(fn (StoreStockLevels $store): array => $store->rows)->all())
            ->and(collect($rows)->pluck('storeCode')->unique()->values()->all())->toBe(['JBR-01', 'JKT-01'])
            ->and(collect($rows)->where('outOfStock', true)->pluck('productCode')->all())->toBe([$this->product]);
        expect(($this->rowsOf)(new StockLevelsExport(storeId: demoStore('JKT-01')->id)))
            ->toEqual(app(StockLevels::class)->handle(storeId: demoStore('JKT-01')->id)[0]->rows);
    });

    it('writes the rows of Expiring Soon', function () {
        expect(($this->rowsOf)(new ExpiringSoonExport('2026-12-15')))
            ->toEqual(app(ExpiringSoon::class)->handle('2026-12-15'))
            ->not->toBeEmpty();
        expect(($this->rowsOf)(new ExpiringSoonExport('2026-12-15', regionId: $this->jabodetabek->id)))
            ->toEqual(app(ExpiringSoon::class)->handle('2026-12-15', regionId: $this->jabodetabek->id));
    });

    it('writes the rows of Stockouts per month, per Store or per Region', function () {
        $read = app(StockoutsPerMonth::class)->handle('2026-11', '2026-12');
        $perStore = new StockoutsPerMonthExport('2026-11', '2026-12');
        $sheet = ($this->xlsx)($perStore)->getActiveSheet();

        expect(($this->rowsOf)($perStore))->toEqual($read->stores)
            ->and(($this->rowsOf)(new StockoutsPerMonthExport('2026-11', '2026-12', perRegion: true)))->toEqual($read->regions)
            ->and($sheet->rangeToArray('A1:G2')[0])->toBe(['Toko', 'Kode toko', 'Wilayah', 'Nov 2026', 'Des 2026', 'Total', null])
            ->and($sheet->rangeToArray('A2:F2', formatData: false)[0])->toEqual(['Sentosa Mart Kemang', 'JKT-01', 'Jabodetabek', 1, 1, 2]);
    });
});

describe('members', function () {
    beforeEach(function () {
        givenScriptedStoreSystems([
            'JKT-01' => [
                'members' => [
                    scriptedMember('CARD-A', 'Ayu Lestari', '2026-12-01'),
                    scriptedMember('CARD-E', 'Eko Saputra', '2026-10-15', phone: '0857 2210 6684'),
                    scriptedMember('CARD-H', 'Hadi Santoso', '2025-01-01'),
                ],
                'lines' => [
                    scriptedSaleLine('2026-09-20 12:00', 25_000, card: 'CARD-H'),
                    scriptedSaleLine('2026-12-15 08:00', 40_000, card: 'CARD-A'),
                    scriptedSaleLine('2026-12-15 09:00', 60_000),
                ],
            ],
            'JBR-01' => [
                'members' => [scriptedMember('CARD-J', 'Joko Susanti', '2025-05-05', 'JBR-01')],
                'lines' => [scriptedSaleLine('2026-12-15 09:30', 240_000, type: SaleLineType::Sale)],
            ],
        ]);

        foreach (Store::query()->orderBy('code')->get() as $store) {
            app(PullMembers::class)->handle($store, $this->referenceTime);
            app(PullSales::class)->handle($store, $this->referenceTime);
        }
    });

    it('writes the rows of Members by Home Store, Member Share and the Inactive list', function () {
        expect(($this->rowsOf)(new MembersByHomeStoreExport('2026-12-15')))
            ->toEqual(app(MembersByHomeStore::class)->handle('2026-12-15')->rows)
            ->toHaveCount(9);
        expect(($this->rowsOf)(new MemberShareExport('2026-12-15', '2026-12-15', regionId: $this->jabodetabek->id)))
            ->toEqual(app(MemberShare::class)->handle('2026-12-15', '2026-12-15', regionId: $this->jabodetabek->id)->stores);
        expect(($this->rowsOf)(new InactiveMembersExport('2026-12-15')))
            ->toEqual(app(InactiveMembers::class)->paginate('2026-12-15', perPage: 100)->items())
            ->toHaveCount(3);
        expect(($this->rowsOf)(new InactiveMembersExport('2026-12-15', search: '0857-2210')))
            ->toEqual(app(InactiveMembers::class)->paginate('2026-12-15', search: '0857-2210')->items())
            ->toHaveCount(1);
    });

    it('writes Member Share and amounts as typed numbers', function () {
        $sheet = ($this->xlsx)(new MemberShareExport('2026-12-15', '2026-12-15', storeId: demoStore('JKT-01')->id))->getActiveSheet();

        expect($sheet->rangeToArray('A1:F2', formatData: false))->toEqual([
            ['Toko', 'Kode toko', 'Wilayah', 'Penjualan (Rp)', 'Penjualan member (Rp)', 'Porsi member (%)'],
            ['Sentosa Mart Kemang', 'JKT-01', 'Jabodetabek', 100_000, 40_000, 40],
        ])->and($sheet->getCell('E2')->getStyle()->getNumberFormat()->getFormatCode())->toBe('"Rp" #,##0');
    });
});

describe('Alert history', function () {
    it('writes the Alerts of a kind raised in a date range, with their recipients', function () {
        $store = Store::factory()->connected()->for($this->jabodetabek)->create(['code' => 'JKT-09', 'name' => 'Sentosa Mart Tebet']);
        $rina = User::factory()->regionalManager($this->jabodetabek)->create(['name' => 'Rina']);
        $raise = fn (AlertKind $kind, string $occurrence, string $at): ?Alert => app(RaiseAlert::class)
            ->handle($kind, $occurrence, $store, wib($at), collect([$rina]), ['changePercent' => -24.0]);
        $raise(AlertKind::SalesDrop, 'sales-drop:a', '2026-12-13 10:00');
        $raise(AlertKind::SalesDrop, 'sales-drop:b', '2026-12-14 10:00');
        $raise(AlertKind::SalesDrop, 'sales-drop:c', '2026-12-15 23:59');
        $raise(AlertKind::LateStore, 'late:x', '2026-12-14 11:00');

        $rows = ($this->rowsOf)(new AlertHistoryExport('2026-12-14', '2026-12-15', AlertKind::SalesDrop));

        expect($rows)->toEqual(app(AlertHistory::class)->paginate('2026-12-14', '2026-12-15', AlertKind::SalesDrop)->items())
            ->and(collect($rows)->map(fn ($row): array => [$row->occurredAt->format('Y-m-d H:i'), $row->recipients])->all())
            ->toBe([['2026-12-15 23:59', 'Rina'], ['2026-12-14 10:00', 'Rina']]);
        expect(($this->rowsOf)(new AlertHistoryExport('2026-12-14', '2026-12-14')))->toHaveCount(2);
    });
});

describe('Status data toko', function () {
    it('writes every Store or those of a status, with their last Pulls and last error', function () {
        User::factory()->biLead()->create();
        app(PullSales::class)->handle(demoStore('JKT-01'), wib('2026-12-15 10:00'));
        app(PullStock::class)->handle(demoStore('JKT-01'), wib('2026-12-15 10:00'));
        app(PullMembers::class)->handle(demoStore('JKT-01'), wib('2026-12-15 10:00'));
        app(StopResponding::class)->handle(demoStore('JKT-01'));
        app(PullSales::class)->handle(demoStore('JKT-01'), wib('2026-12-15 11:00'));
        app(CheckLateStores::class)->handle(wib('2026-12-15 12:30'));
        $at = wib('2026-12-15 12:45');

        expect(($this->rowsOf)(new DataStatusExport($at)))->toEqual(app(DataStatus::class)->handle($at))->toHaveCount(9);

        $sheet = ($this->xlsx)(new DataStatusExport($at, StoreDataStatus::Late))->getActiveSheet();

        expect($sheet->rangeToArray('A1:J1')[0])->toBe(['Toko', 'Kode toko', 'Wilayah', 'Status', 'Penjualan terakhir', 'Stok terakhir', 'Member terakhir', 'Telat sejak', 'Gagal terakhir', 'Error terakhir'])
            ->and($sheet->getHighestRow())->toBe(2)
            ->and([$sheet->getCell('B2')->getValue(), $sheet->getCell('D2')->getValue(), $sheet->getCell('J2')->getValue()])
            ->toBe(['JKT-01', 'Telat', 'Sistem toko tidak merespons']);
        expect((new DataStatusExport($at, StoreDataStatus::Late))->fileName(ExportFormat::Csv))->toBe('status-data-toko-telat-2026-12-15.csv');
    });
});

describe('Report Delivery history', function () {
    it('writes every Report Delivery, newest run first, with its period, Coverage, recipients, status and error', function () {
        ReportDelivery::factory()->create(['report_name' => 'Harian semua toko']);
        ReportDelivery::factory()->failed('Layanan email tidak tersedia')->create([
            'report_name' => 'Harian Jabodetabek',
            'coverage_kind' => ReportCoverageKind::Region,
            'region_id' => $this->jabodetabek->id,
            'period_from' => '2026-12-14',
            'period_to' => '2026-12-14',
            'reference_time' => wib('2026-12-15 07:00'),
        ]);
        $export = new ReportDeliveryHistoryExport($this->referenceTime);

        expect(collect(($this->rowsOf)($export))->pluck('id')->all())
            ->toBe(collect(app(ReportDeliveryHistory::class)->paginate(25)->items())->pluck('id')->all())
            ->toHaveCount(2);

        $sheet = ($this->xlsx)($export)->getActiveSheet();

        expect($sheet->rangeToArray('A1:K1')[0])->toBe(['Jadwal', 'Waktu kirim', 'Laporan', 'Frekuensi', 'Dari', 'Sampai', 'Cakupan', 'Penerima', 'Status', 'Percobaan', 'Keterangan'])
            ->and($sheet->getHighestRow())->toBe(3)
            ->and([$sheet->getCell('C2')->getValue(), $sheet->getCell('G2')->getValue(), $sheet->getCell('H2')->getValue(), $sheet->getCell('I2')->getValue(), $sheet->getCell('J2')->getValue(), $sheet->getCell('K2')->getValue()])
            ->toBe(['Harian Jabodetabek', 'Jabodetabek', 'Dewi Lestari', 'Gagal', 4, 'Layanan email tidak tersedia'])
            ->and([$sheet->getCell('C3')->getValue(), $sheet->getCell('G3')->getValue(), $sheet->getCell('I3')->getValue()])
            ->toBe(['Harian semua toko', 'Semua toko', 'Terkirim']);
        expect($export->fileName(ExportFormat::Csv))->toBe('riwayat-pengiriman-2026-12-15.csv');
    });
});

describe('the Excel row limit', function () {
    beforeEach(function () {
        config(['monitoring.exports.excel_max_rows' => 8]);
        $this->stores = new MembersByHomeStoreExport('2026-12-15');
    });

    it('allows Excel up to the limit and only CSV above it', function () {
        expect(app(ExportAvailability::class)->formats($this->stores))->toBe([ExportFormat::Csv]);
        expect(fn () => app(ExportAvailability::class)->ensureAllowed($this->stores, ExportFormat::Xlsx))
            ->toThrow(ValidationException::class, 'Data terlalu banyak untuk satu sheet Excel (9 baris, maksimal 8). Unduh sebagai CSV.');

        config(['monitoring.exports.excel_max_rows' => 9]);

        expect(app(ExportAvailability::class)->formats($this->stores))->toBe([ExportFormat::Xlsx, ExportFormat::Csv]);
    });

    it('still writes every row as CSV above the limit', function () {
        $handle = fopen('php://memory', 'w+');
        app(CsvWriter::class)->write($this->stores, $handle);
        rewind($handle);
        $lines = array_map(str_getcsv(...), array_filter(explode("\n", (string) stream_get_contents($handle))));

        expect($lines)->toHaveCount(10)
            ->and($lines[0])->toBe(["\u{FEFF}Toko", 'Kode toko', 'Wilayah', 'Baru', 'Aktif', 'Tidak aktif', 'Total'])
            ->and(array_column(array_slice($lines, 1), 1))->toBe(Store::query()->orderBy('code')->pluck('code')->all());
    });
});
