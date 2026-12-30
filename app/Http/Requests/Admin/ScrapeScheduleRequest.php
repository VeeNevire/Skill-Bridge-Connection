<?php

namespace App\Http\Requests\Admin;

use App\Models\ScrapeSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Schedule fields only: used to apply one schedule to many sources at once. */
class ScrapeScheduleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // All optional: no schedule means weekly at 03:00 WIB.
            'schedule' => ['nullable', Rule::in(ScrapeSource::SCHEDULES)],
            'schedule_every' => ['nullable', 'integer', $this->input('schedule') === 'menit' ? 'between:5,10080' : 'between:1,52'],
            'schedule_time' => ['nullable', 'date_format:H:i'],
            'schedule_day' => ['nullable', 'integer', 'between:1,7'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'schedule_every.between' => $this->input('schedule') === 'menit' ? 'Isi antara 5 dan 10080 menit.' : 'Isi antara 1 dan 52 minggu.',
            'schedule_time.date_format' => 'Format jam HH:MM, contoh 07:30.',
        ];
    }

    /**
     * Schedule values ready to save; fields that do not apply to the chosen schedule are cleared.
     *
     * @return array{schedule: string|null, schedule_every: int|null, schedule_time: string|null, schedule_day: int|null}
     */
    public function schedule(): array
    {
        $kind = $this->validated('schedule') ?: ScrapeSource::DEFAULT_SCHEDULE;
        $every = $this->validated('schedule_every');

        return [
            'schedule' => $this->validated('schedule'),
            'schedule_every' => $kind === 'harian' || $every === null ? null : (int) $every,
            'schedule_time' => $kind === 'menit' ? null : $this->validated('schedule_time'),
            'schedule_day' => $kind === 'mingguan' && $this->validated('schedule_day') ? (int) $this->validated('schedule_day') : null,
        ];
    }
}
