<?php

declare(strict_types=1);

namespace App\Features\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** A CSV export: both dates required, in order, and at most ReportPeriod::EXPORT_MAX_DAYS apart. */
final class ReportExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('view-reports');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'od' => ['required', 'date_format:Y-m-d'],
            'do' => ['required', 'date_format:Y-m-d', 'after_or_equal:od'],
            'salon' => ['nullable', 'integer'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if ($this->period()->from->diffInDays($this->period()->to) > ReportPeriod::EXPORT_MAX_DAYS) {
                $validator->errors()->add('od', 'Jeden eksport obejmuje najwyżej dwa lata. Podziel okres na części.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'od.required' => 'Podaj początek okresu.',
            'do.required' => 'Podaj koniec okresu.',
            'od.date_format' => 'Podaj datę w formacie RRRR-MM-DD.',
            'do.date_format' => 'Podaj datę w formacie RRRR-MM-DD.',
            'do.after_or_equal' => 'Koniec okresu nie może być przed początkiem.',
        ];
    }

    /** Exact dates, not clamped like the screen's period. */
    public function period(): ReportPeriod
    {
        return new ReportPeriod(
            CarbonImmutable::createFromFormat('!Y-m-d', $this->string('od')->toString()),
            CarbonImmutable::createFromFormat('!Y-m-d', $this->string('do')->toString()),
        );
    }

    public function salonId(): ?int
    {
        return $this->integer('salon') ?: null;
    }
}
