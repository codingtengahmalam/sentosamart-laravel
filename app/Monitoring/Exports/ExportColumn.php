<?php

namespace App\Monitoring\Exports;

use App\Enums\ExportColumnType;
use App\Monitoring\Rules\BusinessDay;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Maatwebsite\Excel\Columns\Column;
use Maatwebsite\Excel\Columns\Date;
use Maatwebsite\Excel\Columns\DateTime;
use Maatwebsite\Excel\Columns\Decimal;
use Maatwebsite\Excel\Columns\Number;
use Maatwebsite\Excel\Columns\Price;
use Maatwebsite\Excel\Columns\Text;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * One column of an exported table: its Indonesian heading (as on the screen), its type, and
 * how its value is read from a row of the table read. The same column writes the Excel sheet
 * (as a typed Laravel Excel column) and the CSV file.
 */
final readonly class ExportColumn
{
    /** Rupiah amounts: a number shown as "Rp 1.250.000" in Excel. */
    public const string RUPIAH_FORMAT = '"Rp" #,##0';

    public const string INTEGER_FORMAT = '#,##0';

    public const string PERCENT_FORMAT = '0.0';

    public const string DATE_FORMAT = 'dd/mm/yyyy';

    public const string DATE_TIME_FORMAT = 'dd/mm/yyyy hh:mm';

    /**
     * @param  Closure(never): mixed  $value  The value of a row (the read's row object): a string, a number, a Business Day (Y-m-d) or an instant.
     */
    private function __construct(
        public string $title,
        public ExportColumnType $type,
        private Closure $value,
    ) {}

    /**
     * @param  Closure(never): mixed  $value
     */
    public static function text(string $title, Closure $value): self
    {
        return new self($title, ExportColumnType::Text, $value);
    }

    /**
     * @param  Closure(never): (int|null)  $value
     */
    public static function integer(string $title, Closure $value): self
    {
        return new self($title, ExportColumnType::Integer, $value);
    }

    /**
     * @param  Closure(never): (int|float|null)  $value  Rupiah; rounded to whole Rupiah.
     */
    public static function rupiah(string $title, Closure $value): self
    {
        return new self($title, ExportColumnType::Rupiah, $value);
    }

    /**
     * @param  Closure(never): (int|float|null)  $value  In percent (40.5 = 40,5%); rounded to one decimal.
     */
    public static function percent(string $title, Closure $value): self
    {
        return new self($title, ExportColumnType::Percent, $value);
    }

    /**
     * @param  Closure(never): (string|DateTimeInterface|null)  $value  A Business Day (Y-m-d).
     */
    public static function date(string $title, Closure $value): self
    {
        return new self($title, ExportColumnType::Date, $value);
    }

    /**
     * @param  Closure(never): (DateTimeInterface|null)  $value  An instant, written in WIB.
     */
    public static function dateTime(string $title, Closure $value): self
    {
        return new self($title, ExportColumnType::DateTime, $value);
    }

    /**
     * The typed value of a row: string, int, float, a Business Day (Y-m-d), a WIB instant, or
     * null for an empty cell.
     */
    public function value(object $row): string|int|float|CarbonImmutable|null
    {
        $value = ($this->value)($row);

        if ($value === null) {
            return null;
        }

        return match ($this->type) {
            ExportColumnType::Text => (string) $value,
            ExportColumnType::Integer => (int) $value,
            ExportColumnType::Rupiah => (int) round($value),
            ExportColumnType::Percent => round((float) $value, 1),
            ExportColumnType::Date => $value instanceof DateTimeInterface ? BusinessDay::of($value) : (string) $value,
            ExportColumnType::DateTime => CarbonImmutable::instance($value)->setTimezone(BusinessDay::TIMEZONE),
        };
    }

    /**
     * The value as written in a CSV cell: numbers as they are, a date as Y-m-d, an instant as
     * "Y-m-d H:i" in WIB.
     */
    public function csvValue(object $row): string|int|float|null
    {
        $value = $this->value($row);

        return $value instanceof CarbonImmutable ? $value->format('Y-m-d H:i') : $value;
    }

    /**
     * The value as written in an Excel cell: dates as Excel serial numbers. Laravel Excel
     * writes a column's value from a closure as it is, without converting it.
     */
    public function excelValue(object $row): string|int|float|null
    {
        $value = $this->value($row);

        return match (true) {
            $value instanceof CarbonImmutable => ExcelDate::dateTimeToExcel($value),
            $value !== null && $this->type === ExportColumnType::Date => (float) ExcelDate::stringToExcel((string) $value),
            default => $value,
        };
    }

    /**
     * The typed Laravel Excel column: numbers and Rupiah as numbers with a number format,
     * dates as Excel dates, text as text. Empty values stay empty cells.
     */
    public function excelColumn(): Column
    {
        $value = fn (object $row): mixed => $this->excelValue($row);

        $column = match ($this->type) {
            ExportColumnType::Text => Text::make($this->title, $value),
            ExportColumnType::Integer => Number::make($this->title, $value)->format(self::INTEGER_FORMAT),
            ExportColumnType::Rupiah => Price::make($this->title, $value)->currency(self::RUPIAH_FORMAT),
            ExportColumnType::Percent => Decimal::make($this->title, $value)->format(self::PERCENT_FORMAT),
            ExportColumnType::Date => Date::make($this->title, $value)->format(self::DATE_FORMAT),
            ExportColumnType::DateTime => DateTime::make($this->title, $value)->format(self::DATE_TIME_FORMAT),
        };

        return $column->nullable();
    }
}
