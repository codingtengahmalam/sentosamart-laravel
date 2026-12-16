<?php

namespace App\Livewire\Concerns;

use App\Monitoring\Reads\SalesPeriod;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;

/**
 * The period filter of the monitoring pages (Penjualan, Member card, ...): today, the last 7
 * or 30 Business Days, or chosen dates, kept in the URL as `from` and `to` (the export filter
 * names, ExportTable). Neither means today. Call applyPeriodFromUrl() in mount(); render the
 * controls with `<x-monitoring.period-presets>` and `<x-monitoring.period-dates>`.
 */
trait FiltersByPeriod
{
    /** The period presets, by their number of days. */
    public const array PRESETS = [1 => 'Hari ini', 7 => '7 hari', 30 => '30 hari'];

    /** The first Business Day (Y-m-d), or '' for today. */
    #[Url(history: true, except: '')]
    public string $from = '';

    /** The last Business Day (Y-m-d), or '' for today. */
    #[Url(history: true, except: '')]
    public string $to = '';

    /** Whether the chosen-dates form is open. */
    public bool $choosingDates = false;

    public string $customFrom = '';

    public string $customTo = '';

    /**
     * Falls back to today when the URL's period is not a valid range, and opens the
     * chosen-dates form when it is not a preset.
     */
    protected function applyPeriodFromUrl(): void
    {
        if (! $this->isValidRange($this->from, $this->to)) {
            $this->from = '';
            $this->to = '';
        }

        $this->choosingDates = $this->preset() === null;
        $this->customFrom = $this->period()->from;
        $this->customTo = $this->period()->to;
    }

    /**
     * The period's query filters, for links and exports; none for today.
     *
     * @return array<string, string>
     */
    public function periodFilters(): array
    {
        return array_filter(['from' => $this->from, 'to' => $this->to], fn (string $day): bool => $day !== '');
    }

    /**
     * Shows a preset: the last `$days` Business Days up to today.
     */
    public function choosePreset(int $days): void
    {
        if (! array_key_exists($days, self::PRESETS)) {
            return;
        }

        $today = BusinessDay::of(CarbonImmutable::now());
        $this->from = $days === 1 ? '' : BusinessDay::addDays($today, 1 - $days);
        $this->to = $days === 1 ? '' : $today;
        $this->choosingDates = false;
        $this->customFrom = $this->period()->from;
        $this->customTo = $this->period()->to;
        $this->resetValidation();
    }

    public function chooseDates(): void
    {
        $this->choosingDates = true;
    }

    /**
     * Shows the chosen Business Days, both included, up to today.
     */
    public function applyDates(): void
    {
        $today = BusinessDay::of(CarbonImmutable::now());

        $this->validate([
            'customFrom' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'customTo' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today, 'after_or_equal:customFrom'],
        ], [
            'required' => ':Attribute wajib diisi.',
            'date_format' => ':Attribute harus berupa tanggal.',
            'customFrom.before_or_equal' => 'Tanggal awal tidak boleh setelah hari ini.',
            'customTo.before_or_equal' => 'Tanggal akhir tidak boleh setelah hari ini.',
            'customTo.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ], [
            'customFrom' => 'tanggal awal',
            'customTo' => 'tanggal akhir',
        ]);

        $this->from = $this->customFrom;
        $this->to = $this->customTo;
    }

    /**
     * The period shown: the chosen Business Days, or today.
     */
    public function period(): SalesPeriod
    {
        $now = CarbonImmutable::now();

        return $this->from === '' || $this->to === ''
            ? SalesPeriod::today($now)
            : SalesPeriod::between($this->from, $this->to, $now);
    }

    /**
     * The preset the period matches (its number of days), or null for chosen dates.
     */
    public function preset(): ?int
    {
        $period = $this->period();

        if ($period->isToday()) {
            return 1;
        }

        return $period->isLive() && array_key_exists($period->dayCount(), self::PRESETS) ? $period->dayCount() : null;
    }

    private function isValidRange(string $from, string $to): bool
    {
        if ($from === '' && $to === '') {
            return true;
        }

        return BusinessDay::isValid($from) && BusinessDay::isValid($to) && $from <= $to;
    }
}
