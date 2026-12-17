<?php

use App\Support\DeltaDirection;
use App\Support\Format;
use Carbon\CarbonImmutable;

describe('rupiah', function () {
    it('formats full amounts with a dot thousands separator and no space after Rp', function (int|float $amount, string $expected) {
        expect(Format::rupiah($amount))->toBe($expected);
    })->with([
        [21_400_000, 'Rp21.400.000'],
        [78_750, 'Rp78.750'],
        [999, 'Rp999'],
        [1_000, 'Rp1.000'],
        [0, 'Rp0'],
        [1_234.6, 'Rp1.235'],
    ]);

    it('uses the Unicode minus for negative amounts', function () {
        expect(Format::rupiah(-21_400_000))->toBe('−Rp21.400.000');
        expect(Format::rupiah(-0.4))->toBe('Rp0');
    });
});

describe('rupiahShort', function () {
    it('abbreviates with ribu, juta and miliar thresholds and three significant digits', function (int|float $amount, string $expected) {
        expect(Format::rupiahShort($amount))->toBe($expected);
    })->with([
        [4_820_000_000, 'Rp4,82 M'],
        [61_800_000, 'Rp61,8 jt'],
        [412_000, 'Rp412 rb'],
        [999, 'Rp999'],
        [1_000, 'Rp1,00 rb'],
        [77_049, 'Rp77,0 rb'],
        [999_999, 'Rp1,00 jt'],
        [999_499_999, 'Rp999 jt'],
        [999_500_000, 'Rp1,00 M'],
        [1_500_000_000_000, 'Rp1.500 M'],
        [0, 'Rp0'],
    ]);

    it('rounds to the decimal comma', function () {
        expect(Format::rupiahShort(4_825_000_000))->toBe('Rp4,83 M');
        expect(Format::rupiahShort(9_996_000))->toBe('Rp10,0 jt');
        expect(Format::rupiahShort(99_960_000))->toBe('Rp100 jt');
    });

    it('uses the Unicode minus for negative amounts', function () {
        expect(Format::rupiahShort(-61_800_000))->toBe('−Rp61,8 jt');
        expect(Format::rupiahShort(-412))->toBe('−Rp412');
    });
});

describe('compact', function () {
    it('abbreviates counts', function (int|float $value, string $expected) {
        expect(Format::compact($value))->toBe($expected);
    })->with([
        [59_100, '59,1 rb'],
        [118_600_000, '119 jt'],
        [10_100, '10,1 rb'],
        [2_500_000_000, '2,50 M'],
        [412, '412'],
        [0, '0'],
    ]);

    it('uses the Unicode minus for negative counts', function () {
        expect(Format::compact(-59_100))->toBe('−59,1 rb');
    });
});

describe('delta', function () {
    it('shows direction, one decimal and the unit', function (int|float $value, string $unit, string $expected) {
        expect(Format::delta($value, $unit))->toBe($expected);
    })->with([
        [3.1, 'percent', '▲ 3,1%'],
        [-24, 'percent', '▼ 24,0%'],
        [0.9, 'points', '▲ 0,9 poin'],
        [-1.44, 'points', '▼ 1,4 poin'],
        [0, 'percent', '0,0%'],
        [0, 'points', '0,0 poin'],
        [0.04, 'percent', '0,0%'],
        [-0.04, 'percent', '0,0%'],
        [12.35, 'percent', '▲ 12,4%'],
    ]);

    it('exposes the direction', function () {
        expect(Format::deltaDirection(3.1))->toBe(DeltaDirection::Up);
        expect(Format::deltaDirection(-24))->toBe(DeltaDirection::Down);
        expect(Format::deltaDirection(0))->toBe(DeltaDirection::Flat);
        expect(Format::deltaDirection(-0.04))->toBe(DeltaDirection::Flat);
    });

    it('gives each direction a tone and a spoken label', function () {
        expect(DeltaDirection::Up->tone())->toBe('positive');
        expect(DeltaDirection::Down->tone())->toBe('negative');
        expect(DeltaDirection::Flat->tone())->toBe('neutral');
        expect(DeltaDirection::Up->label())->toBe('naik');
        expect(DeltaDirection::Down->label())->toBe('turun');
        expect(DeltaDirection::Flat->label())->toBe('tetap');
    });

    it('can leave out the arrow', function () {
        expect(Format::delta(3.1, 'percent', arrow: false))->toBe('3,1%');
        expect(Format::delta(-0.9, 'points', arrow: false))->toBe('0,9 poin');
    });

    it('rejects unknown units', function () {
        Format::delta(1, 'kg');
    })->throws(InvalidArgumentException::class);
});

describe('time', function () {
    it('converts UTC to WIB', function () {
        expect(Format::time(CarbonImmutable::parse('2026-12-12 16:45:00', 'UTC')))->toBe('23.45 WIB');
        expect(Format::time(CarbonImmutable::parse('2026-12-12 17:00:00', 'UTC')))->toBe('00.00 WIB');
    });

    it('keeps times already in WIB', function () {
        expect(Format::time(new DateTimeImmutable('2026-12-12 07:05:00', new DateTimeZone('Asia/Jakarta'))))->toBe('07.05 WIB');
    });
});

describe('date', function () {
    it('formats short dates with Indonesian month abbreviations', function () {
        expect(Format::date(CarbonImmutable::parse('2026-12-12 10:00:00', 'Asia/Jakarta')))->toBe('12 Des 2026');
        expect(Format::date(CarbonImmutable::parse('2026-08-11 10:00:00', 'Asia/Jakarta')))->toBe('11 Agu 2026');
        expect(Format::date(CarbonImmutable::parse('2027-01-01 10:00:00', 'Asia/Jakarta')))->toBe('1 Jan 2027');
    });

    it('formats long dates with Indonesian day and month names', function () {
        expect(Format::date(CarbonImmutable::parse('2026-12-12 10:00:00', 'Asia/Jakarta'), long: true))->toBe('Sabtu, 12 Desember 2026');
        expect(Format::date(CarbonImmutable::parse('2026-12-13 10:00:00', 'Asia/Jakarta'), long: true))->toBe('Minggu, 13 Desember 2026');
        expect(Format::date(CarbonImmutable::parse('2027-01-01 10:00:00', 'Asia/Jakarta'), long: true))->toBe('Jumat, 1 Januari 2027');
    });

    it('uses the WIB date for UTC input', function () {
        $lateUtc = CarbonImmutable::parse('2026-12-11 18:30:00', 'UTC');

        expect(Format::date($lateUtc))->toBe('12 Des 2026');
        expect(Format::date($lateUtc, long: true))->toBe('Sabtu, 12 Desember 2026');
    });
});

describe('dateRange', function () {
    it('names a range of days once per shared month and year', function (string $from, string $to, bool $long, string $expected) {
        expect(Format::dateRange(CarbonImmutable::parse($from, 'Asia/Jakarta'), CarbonImmutable::parse($to, 'Asia/Jakarta'), $long))->toBe($expected);
    })->with([
        'one month' => ['2026-12-01', '2026-12-12', true, '1 sampai 12 Desember 2026'],
        'one month, short' => ['2026-11-19', '2026-11-30', false, '19 sampai 30 Nov 2026'],
        'two months' => ['2026-09-15', '2026-12-14', true, '15 September sampai 14 Desember 2026'],
        'two years' => ['2026-12-20', '2027-01-05', false, '20 Des 2026 sampai 5 Jan 2027'],
        'one day' => ['2026-12-12', '2026-12-12', true, '12 Desember 2026'],
    ]);
});

describe('integer', function () {
    it('formats whole counts with a dot thousands separator and the Unicode minus', function () {
        expect(Format::integer(14))->toBe('14');
        expect(Format::integer(12345))->toBe('12.345');
        expect(Format::integer(-1200))->toBe('−1.200');
    });
});

describe('weekday', function () {
    it('names the WIB weekday', function () {
        expect(Format::weekday(CarbonImmutable::parse('2026-12-12 10:00:00', 'Asia/Jakarta')))->toBe('Sabtu');
        expect(Format::weekday(CarbonImmutable::parse('2026-12-14 18:30:00', 'UTC')))->toBe('Selasa');
    });
});

describe('percent', function () {
    it('formats shares with a decimal comma', function (int|float $value, int $decimals, string $expected) {
        expect(Format::percent($value, $decimals))->toBe($expected);
    })->with([
        [41.6, 1, '41,6%'],
        [41.649, 1, '41,6%'],
        [100, 1, '100,0%'],
        [0, 1, '0,0%'],
        [-2, 1, '−2,0%'],
        [-0.04, 1, '0,0%'],
        [33.333, 0, '33%'],
    ]);
});

describe('phone', function () {
    it('groups the digits of a phone number by four', function (string $phone, string $expected) {
        expect(Format::phone($phone))->toBe($expected);
    })->with([
        ['085722106684', '0857 2210 6684'],
        ['0857-2210-6684', '0857 2210 6684'],
        ['08121234567', '0812 1234 567'],
        ['12345', '12345'],
    ]);
});

describe('duration', function () {
    it('writes days, hours and minutes, leaving out the zero parts and seconds', function (int $seconds, string $expected) {
        expect(Format::duration($seconds))->toBe($expected);
    })->with([
        [2 * 3600 + 53 * 60 + 59, '2 jam 53 menit'],
        [3 * 3600, '3 jam'],
        [45 * 60, '45 menit'],
        [30, 'kurang dari 1 menit'],
        [-60, 'kurang dari 1 menit'],
        [26 * 3600 + 5 * 60, '1 hari 2 jam'],
        [3 * 86_400, '3 hari'],
    ]);
});
