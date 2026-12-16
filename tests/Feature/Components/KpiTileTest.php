<?php

test('a positive delta renders an up arrow in the positive tone', function () {
    $view = $this->blade(
        '<x-nb.kpi-tile label="Penjualan" value="Rp4,82 M" :delta="3.1" comparison="vs rata-rata Sabtu" />',
    );

    $view->assertSeeInOrder(['Penjualan', 'Rp4,82 M', '▲', '3,1%', 'vs rata-rata Sabtu']);
    $view->assertSee('data-tone="positive"', false);
    $view->assertSee('naik');
    $view->assertDontSee('▼');
});

test('a negative delta renders a down arrow in the negative tone', function () {
    $view = $this->blade('<x-nb.kpi-tile label="Margin" value="18,2%" :delta="-0.9" unit="points" />');

    $view->assertSeeInOrder(['Margin', '18,2%', '▼', '0,9 poin']);
    $view->assertSee('data-tone="negative"', false);
    $view->assertSee('turun');
    $view->assertDontSee('▲');
});

test('a flat delta renders no arrow in the neutral tone', function () {
    $view = $this->blade('<x-nb.kpi-tile label="Transaksi" value="61.204" :delta="0.02" />');

    $view->assertSee('0,0%');
    $view->assertSee('data-tone="neutral"', false);
    $view->assertDontSee('▲');
    $view->assertDontSee('▼');
});

test('no delta element renders when no delta is given', function () {
    $view = $this->blade('<x-nb.kpi-tile label="Member aktif" value="18.402" comparison="vs rata-rata Sabtu" />');

    $view->assertSeeInOrder(['Member aktif', '18.402']);
    $view->assertDontSee('data-kpi-delta', false);
    $view->assertDontSee('vs rata-rata Sabtu');
    $view->assertDontSee('▲');
    $view->assertDontSee('▼');
});

test('the sparkline slot renders below the value', function () {
    $view = $this->blade(
        '<x-nb.kpi-tile label="Penjualan" value="Rp4,82 M"><x-slot:sparkline>tren-7-hari</x-slot:sparkline></x-nb.kpi-tile>',
    );

    $view->assertSeeInOrder(['Rp4,82 M', 'tren-7-hari']);
});
