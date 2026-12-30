<?php

namespace App\Http\Requests\Admin;

class ScrapeSourceRequest extends ScrapeScheduleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            // Optional: empty means the AI searches the web using the keywords instead. Only public web pages.
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'keywords' => ['nullable', 'required_without:url', 'string', 'max:500'],
            'is_active' => ['boolean'],
            ...parent::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama sumber wajib diisi.',
            'url.url' => 'URL harus diawali http:// atau https://.',
            'keywords.required_without' => 'Isi kata kunci pencarian AI jika URL website dikosongkan.',
            ...parent::messages(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function source(): array
    {
        return [...$this->safe()->except(['schedule', 'schedule_every', 'schedule_time', 'schedule_day']), ...$this->schedule()];
    }
}
