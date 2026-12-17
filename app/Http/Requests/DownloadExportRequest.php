<?php

namespace App\Http\Requests;

use App\Enums\ExportFormat;
use App\Enums\ExportTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The query string of a table download: `format` (xlsx or csv) and the table's filters
 * (ExportTable::rules()). Who may download is checked by the route (`can:export`) and, for a
 * table whose screen needs more, by the table's own ability (ExportTable::ability()).
 */
class DownloadExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->table()->ability();

        return $ability === null || ($this->user()?->can($ability) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', Rule::enum(ExportFormat::class)],
            ...$this->table()->rules(),
        ];
    }

    public function table(): ExportTable
    {
        $table = $this->route('table');

        return $table instanceof ExportTable ? $table : ExportTable::from((string) $table);
    }

    public function exportFormat(): ExportFormat
    {
        return ExportFormat::from($this->validated('format'));
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return collect($this->validated())->except('format')->all();
    }
}
