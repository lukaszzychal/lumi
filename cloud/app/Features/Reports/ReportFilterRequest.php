<?php

declare(strict_types=1);

namespace App\Features\Reports;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** ?od=, ?do= and ?salon= of the reports screen. A malformed date is a form error, never a 500. */
final class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('view-reports');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'od' => ['nullable', 'date_format:Y-m-d'],
            'do' => ['nullable', 'date_format:Y-m-d'],
            'salon' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'od.date_format' => 'Podaj datę w formacie RRRR-MM-DD.',
            'do.date_format' => 'Podaj datę w formacie RRRR-MM-DD.',
        ];
    }

    public function period(): ReportPeriod
    {
        return ReportPeriod::fromInput($this->query('od') ? (string) $this->query('od') : null, $this->query('do') ? (string) $this->query('do') : null);
    }

    public function salonId(): ?int
    {
        return $this->integer('salon') ?: null;
    }
}
