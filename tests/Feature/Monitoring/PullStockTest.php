<?php

use App\Enums\AlertKind;
use App\Enums\PullKind;
use App\Enums\PullOutcome;
use App\Enums\StoreStatus;
use App\Mail\StockoutAlert;
use App\Models\Alert;
use App\Models\Region;
use App\Models\Stockout;
use App\Models\User;
use App\Monitoring\Actions\ClearOutOfStock;
use App\Monitoring\Actions\ForceOutOfStock;
use App\Monitoring\Actions\PullStock;
use App\Monitoring\Reads\StockLevels;
use App\Monitoring\StoreSystem\StockBatchData;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    givenDemoStores();
    /** Tuesday 15 December 2026, 10:00 WIB. */
    $this->referenceTime = wib('2026-12-15 10:00');
    $this->pullStock = fn (string $storeCode, string $at) => app(PullStock::class)->handle(demoStore($storeCode), wib($at));
    $this->openStockoutCodes = fn (string $storeCode): array => demoStore($storeCode)->stockouts()->open()->with('product')->get()
        ->map(fn (Stockout $stockout): string => $stockout->product->code)->sort()->values()->all();
    Mail::fake();
});

it('keeps the current Batches per product and the last stock Pull time, and connects the Store', function () {
    $store = demoStore('JKT-01');

    $result = app(PullStock::class)->handle($store, $this->referenceTime);

    $simulated = simulatedStoreSystem('JKT-01')->stock($this->referenceTime);
    $expectedTotals = collect($simulated)
        ->groupBy('productCode')
        ->map(fn ($batches): int => $batches->sum(fn (StockBatchData $batch): int => $batch->quantity))
        ->filter()
        ->sortKeys()
        ->all();

    expect($result)
        ->outcome->toBe(PullOutcome::Success)
        ->recordCount->toBe(count($simulated))
        ->becameConnected->toBeTrue();
    expect($store->fresh())
        ->status->toBe(StoreStatus::Connected)
        ->lastSuccessfulPullAt(PullKind::Stock)->toEqual($this->referenceTime);

    $levels = app(StockLevels::class)->handle(storeId: $store->id);

    expect($levels)->toHaveCount(1);
    expect($levels[0]->store->code)->toBe('JKT-01');
    expect($levels[0]->lastStockPullAt)->toEqual($this->referenceTime);
    expect(collect($levels[0]->rows)->mapWithKeys(fn ($row): array => [$row->productCode => $row->quantity])->sortKeys()->all())
        ->toBe($expectedTotals);
});

it('opens one Stockout when a Carried Product is first seen at zero, emailing each Regional Manager of the Region once', function () {
    $jabodetabek = Region::query()->where('name', 'Jabodetabek')->sole();
    $yohana = User::factory()->regionalManager($jabodetabek)->create(['name' => 'Yohana']);
    $dian = User::factory()->regionalManager($jabodetabek)->create(['name' => 'Dian']);
    $disabled = User::factory()->regionalManager($jabodetabek)->disabled()->create();
    $otherRegion = User::factory()->regionalManager(Region::query()->where('name', '!=', 'Jabodetabek')->first())->create();
    $biLead = User::factory()->biLead()->create();
    $product = productOnShelf('JKT-01', $this->referenceTime);
    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    Mail::assertNothingOutgoing();

    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-12-15 11:00');

    expect(($this->openStockoutCodes)('JKT-01'))->toBe([$product]);
    $stockout = Stockout::query()->sole();
    expect($stockout->started_at)->toEqual(wib('2026-12-15 11:00'));
    expect(Alert::query()->sole())
        ->kind->toBe(AlertKind::Stockout)
        ->stockout_id->toBe($stockout->id)
        ->occurred_at->toEqual(wib('2026-12-15 11:00'));
    Mail::assertSentCount(2);
    Mail::assertSent(StockoutAlert::class, fn (StockoutAlert $mail): bool => $mail->hasTo($yohana->email));
    Mail::assertSent(StockoutAlert::class, fn (StockoutAlert $mail): bool => $mail->hasTo($dian->email));
    Mail::assertNotSent(StockoutAlert::class, fn (StockoutAlert $mail): bool => $mail->hasTo($disabled->email) || $mail->hasTo($otherRegion->email) || $mail->hasTo($biLead->email));
    expect(Alert::query()->sole()->recipients()->whereNotNull('sent_at')->pluck('user_id')->sort()->values()->all())
        ->toBe(collect([$yohana->id, $dian->id])->sort()->values()->all());

    // Still Out of Stock: no new Stockout, no new email.
    ($this->pullStock)('JKT-01', '2026-12-15 12:00');

    expect(Stockout::query()->count())->toBe(1);
    expect(Alert::query()->count())->toBe(1);
    Mail::assertSentCount(2);
    expect(collect(app(StockLevels::class)->handle(storeId: demoStore('JKT-01')->id)[0]->rows)->first())
        ->productCode->toBe($product)
        ->quantity->toBe(0)
        ->outOfStock->toBeTrue();
});

it('closes the Stockout when the product is seen above zero again, and the next zero is a new Stockout with a new Alert', function () {
    $regionalManager = User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    $product = productOnShelf('JKT-01', $this->referenceTime);
    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-12-15 11:00');

    app(ClearOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-12-15 12:00');

    expect(($this->openStockoutCodes)('JKT-01'))->toBe([]);
    expect(Stockout::query()->sole()->ended_at)->toEqual(wib('2026-12-15 12:00'));

    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);
    ($this->pullStock)('JKT-01', '2026-12-15 13:00');

    expect(($this->openStockoutCodes)('JKT-01'))->toBe([$product]);
    expect(Stockout::query()->count())->toBe(2);
    expect(Alert::query()->count())->toBe(2);
    Mail::assertSent(StockoutAlert::class, 2);
    Mail::assertSent(StockoutAlert::class, fn (StockoutAlert $mail): bool => $mail->hasTo($regionalManager->email));
});

it('never counts a product the Store has never carried as Out of Stock', function () {
    User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    $product = productOnShelf('JKT-01', $this->referenceTime);
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);

    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    ($this->pullStock)('JKT-01', '2026-12-15 11:00');

    expect(Stockout::query()->count())->toBe(0);
    Mail::assertNothingOutgoing();
    $rows = collect(app(StockLevels::class)->handle(storeId: demoStore('JKT-01')->id)[0]->rows);
    expect($rows->pluck('productCode'))->not->toContain($product);
    expect($rows->every(fn ($row): bool => ! $row->outOfStock && $row->quantity > 0))->toBeTrue();
});

it('records the Alert of a Region with no Regional Manager without emailing anyone', function () {
    $product = productOnShelf('JBR-01', $this->referenceTime);
    ($this->pullStock)('JBR-01', '2026-12-15 10:00');
    app(ForceOutOfStock::class)->handle(demoStore('JBR-01'), $product);

    ($this->pullStock)('JBR-01', '2026-12-15 11:00');

    expect(Alert::query()->sole())
        ->kind->toBe(AlertKind::Stockout)
        ->store_id->toBe(demoStore('JBR-01')->id);
    expect(Alert::query()->sole()->recipients()->count())->toBe(0);
    Mail::assertNothingOutgoing();
});

it('does not pull a Deactivated Store, so it raises no Alert', function () {
    User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    $product = productOnShelf('JKT-01', $this->referenceTime);
    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    demoStore('JKT-01')->forceFill(['status' => StoreStatus::Deactivated, 'deactivated_at' => wib('2026-12-15 10:30')])->save();
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);

    $result = ($this->pullStock)('JKT-01', '2026-12-15 11:00');

    expect($result->outcome)->toBe(PullOutcome::Skipped);
    expect(Stockout::query()->count())->toBe(0);
    expect(Alert::query()->count())->toBe(0);
    Mail::assertNothingOutgoing();
});

it('skips a stock Pull at a Reference Time before the Store\'s last one', function () {
    ($this->pullStock)('JKT-01', '2026-12-15 12:00');

    $result = ($this->pullStock)('JKT-01', '2026-12-15 11:00');

    expect($result->outcome)->toBe(PullOutcome::Skipped);
    expect(demoStore('JKT-01')->pulls()->count())->toBe(1);
    expect(demoStore('JKT-01')->lastSuccessfulPullAt(PullKind::Stock))->toEqual(wib('2026-12-15 12:00'));
});

it('emails the Stockout Alert in the Sentosa Mart theme, with the figures and a link to the Stok page', function () {
    $regionalManager = User::factory()->regionalManager(demoStore('JKT-01')->region)->create();
    $product = productOnShelf('JKT-01', $this->referenceTime);
    ($this->pullStock)('JKT-01', '2026-12-15 10:00');
    app(ForceOutOfStock::class)->handle(demoStore('JKT-01'), $product);

    ($this->pullStock)('JKT-01', '2026-12-15 11:00');

    $store = demoStore('JKT-01');
    $productName = Alert::query()->sole()->product->name;
    Mail::assertSent(StockoutAlert::class, function (StockoutAlert $mail) use ($regionalManager, $store, $productName): bool {
        $mail->assertHasSubject("[Stok habis] {$productName} di {$store->name}");
        $mail->assertSeeInText("{$productName} habis di {$store->name}");
        $mail->assertSeeInText('Stok menyentuh nol pukul 11.00 WIB.');
        $mail->assertSeeInText($store->region->name);
        $mail->assertSeeInText('Terjual hari ini');
        $mail->assertSeeInText(route('stock.index', ['region' => $store->region_id, 'store' => $store->id]));
        $mail->assertSeeInText('Alert ini tidak dikirim ulang sampai stok terisi lagi.');
        $mail->assertSeeInHtml('Sentosa Mart');
        $mail->assertSeeInHtml('Stok habis');
        $mail->assertSeeInHtml('#0f5c6b');

        return $mail->hasTo($regionalManager->email);
    });
});
