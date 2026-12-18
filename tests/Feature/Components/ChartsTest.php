<?php

/**
 * Inline `height`, `width` and `bottom` percentages are the charts' output: they are asserted, Tailwind classes are not.
 */
describe('bar chart', function () {
    test('bar heights are proportional to the axis maximum', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[25, 50, 100]" :labels="[\'06\', \'07\', \'08\']" />');

        $view->assertSeeInOrder(['height: 25%', 'height: 50%', 'height: 100%'], false);
    });

    test('the axis maximum rounds up on the leading digit and the gridlines follow it', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[60e6, 431e6]" />');

        $view->assertSeeInOrder(['height: 12%', 'height: 86.2%'], false);
        $view->assertSeeInOrder(['0', '200 jt', '400 jt']);
        $view->assertDontSee('600 jt');
    });

    test('per-bar averages sit at their position on the same scale', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[50, 100]" :average="[40, 80]" />');

        $view->assertSeeInOrder(['height: 50%', 'bottom: 40%', 'height: 100%', 'bottom: 80%'], false);
    });

    test('a single average draws one line at its position', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[20, 80]" :average="50" />');

        expect(substr_count((string) $view, 'data-chart-average'))->toBe(1);
        $view->assertSee('bottom: 50%', false);
    });

    test('empty data renders without errors and says so', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[]" />');

        $view->assertSee('Penjualan per jam: Belum ada data');
        $view->assertDontSee('data-chart-bar', false);
    });

    test('all-zero data renders zero-height bars', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[0, 0]" :average="0" />');

        expect(substr_count((string) $view, 'height: 0%'))->toBe(2);
    });

    test('the accessible table names the chart and lists every value', function () {
        $view = $this->blade('<x-nb.bar-chart label="Penjualan per jam" :values="[60e6, 50e6]" :labels="[\'06\', \'07\']" :average="[64e6, 205e6]" average-label="Rata-rata Sabtu" format="rupiahShort" current />');

        $view->assertSee('<caption>Penjualan per jam</caption>', false);
        $view->assertSeeInOrder(['Rata-rata Sabtu', '06', 'Rp60,0 jt', 'Rp64,0 jt', '07 (berjalan)', 'Rp50,0 jt', 'Rp205 jt']);
    });
});

describe('grouped bar chart', function () {
    test('bars are proportional to the largest value of any series', function () {
        $view = $this->blade('<x-nb.grouped-bar-chart label="Bandingkan wilayah" :groups="[[\'label\' => \'A\', \'values\' => [200, 150]], [\'label\' => \'B\', \'values\' => [100, 50]]]" />');

        $view->assertSeeInOrder(['height: 100%', 'height: 75%', 'height: 50%', 'height: 25%'], false);
        $view->assertSee('<caption>Bandingkan wilayah</caption>', false);
    });

    test('empty data renders without errors', function () {
        $this->blade('<x-nb.grouped-bar-chart label="Bandingkan wilayah" :groups="[]" />')
            ->assertSee('Bandingkan wilayah: Belum ada data');
    });
});

describe('bar list', function () {
    test('widths are proportional to the maximum and the marker sits on the same scale', function () {
        $view = $this->blade('<x-nb.bar-list label="Penjualan per toko" :items="[[\'label\' => \'A\', \'value\' => 80, \'marker\' => 100], [\'label\' => \'B\', \'value\' => 40]]" />');

        $view->assertSeeInOrder(['width: 80%', 'left: 100%', 'width: 40%'], false);
        $view->assertSee('<caption>Penjualan per toko</caption>', false);
    });

    test('an item\'s meta line renders under its label and in the text alternative', function () {
        $view = $this->blade('<x-nb.bar-list label="Wilayah" :items="[[\'label\' => \'Jabodetabek\', \'meta\' => \'48 toko\', \'value\' => 80], [\'label\' => \'Jawa Barat\', \'value\' => 40]]" />');

        $view->assertSeeInOrder(['Jabodetabek', '48 toko', 'Jawa Barat'])
            ->assertSee('<th scope="row">Jabodetabek, 48 toko</th>', false)
            ->assertSee('<th scope="row">Jawa Barat</th>', false);
    });

    test('all-zero and empty data render without errors', function () {
        $this->blade('<x-nb.bar-list label="Kategori" :items="[[\'label\' => \'A\', \'value\' => 0]]" />')
            ->assertSee('width: 0%', false);
        $this->blade('<x-nb.bar-list label="Kategori" :items="[]" />')
            ->assertSee('Kategori: Belum ada data');
    });
});

describe('stacked bar', function () {
    test('segments are shares of the row total', function () {
        $view = $this->blade('<x-nb.stacked-bar label="Porsi member" :rows="[[\'label\' => \'Nasional\', \'values\' => [41.6, 58.4]]]" />');

        $view->assertSeeInOrder(['width: 41.6%', 'width: 58.4%'], false);
        $view->assertSee('41,6%');
        $view->assertSee('<caption>Porsi member</caption>', false);
    });

    test('an all-zero row renders without errors', function () {
        $this->blade('<x-nb.stacked-bar label="Porsi member" :rows="[[\'label\' => \'Nasional\', \'values\' => [0, 0]]]" />')
            ->assertSee('0,0%');
    });
});

describe('sparkline', function () {
    test('bars are proportional to the maximum and the summary is spoken', function () {
        $view = $this->blade('<x-nb.sparkline label="Tren" :values="[50, 100]" :labels="[\'Jum\', \'Sab\']" current />');

        $view->assertSeeInOrder(['height: 50%', 'height: 100%'], false);
        $view->assertSee('Tren: Jum 50, Sab 100 (berjalan)');
    });

    test('empty data renders without errors', function () {
        $this->blade('<x-nb.sparkline label="Tren" :values="[]" />')->assertSee('Tren: belum ada data');
    });
});

describe('freshness bar', function () {
    test('the on-time share is proportional to the total', function () {
        $view = $this->blade('<x-nb.freshness-bar label="Penjualan" :fresh="139" :total="142" />');

        $view->assertSee('width: 97.9%', false);
        $view->assertSee('139 dari 142 toko tepat waktu, 3 telat');
    });

    test('zero stores render without errors', function () {
        $this->blade('<x-nb.freshness-bar label="Penjualan" :fresh="0" :total="0" />')
            ->assertSee('0 dari 0 toko tepat waktu, 0 telat');
    });
});

test('the legend lists every series by name', function () {
    $this->blade('<x-nb.legend :items="[[\'label\' => \'Hari ini\'], [\'label\' => \'Rata-rata Sabtu\', \'swatch\' => \'average\']]" />')
        ->assertSeeInOrder(['Hari ini', 'Rata-rata Sabtu']);
});
