<?php

namespace App\Models;

use App\Enums\OpportunityType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A website the scraper reads scholarships, internships or jobs from.
 *
 * @property int $id
 * @property string $name
 * @property OpportunityType $type
 * @property string|null $url
 * @property string|null $keywords
 * @property bool $is_active
 * @property Carbon|null $last_run_at
 * @property string|null $schedule
 * @property int|null $schedule_every
 * @property string|null $schedule_time
 * @property int|null $schedule_day
 * @property CarbonInterface|null $next_run_at
 */
#[Fillable(['name', 'type', 'url', 'keywords', 'is_active', 'schedule', 'schedule_every', 'schedule_time', 'schedule_day'])]
class ScrapeSource extends Model
{
    protected function casts(): array
    {
        return [
            'type' => OpportunityType::class,
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
            'schedule_every' => 'integer',
            'schedule_day' => 'integer',
            'next_run_at' => 'datetime',
        ];
    }

    // ponytail: one fixed admin timezone; make it a setting if admins outside WIB appear.
    public const TIMEZONE = 'Asia/Jakarta';

    protected static function booted(): void
    {
        // Any change to the schedule restarts the countdown from now.
        static::saving(function (ScrapeSource $source) {
            if ($source->isDirty(['schedule', 'schedule_every', 'schedule_time', 'schedule_day']) || ! $source->next_run_at) {
                $source->next_run_at = $source->firstRunAfter(now());
            }
        });
    }

    /** Schedules the admin can pick; a source without one runs weekly. */
    public const SCHEDULES = ['harian', 'menit', 'mingguan'];

    public const DEFAULT_SCHEDULE = 'mingguan';

    /** ISO weekday names (1 = Senin). */
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function scheduleKind(): string
    {
        return $this->schedule ?: self::DEFAULT_SCHEDULE;
    }

    /** First run once a schedule is set: the next matching time for daily/weekly, one interval away for minutes. */
    public function firstRunAfter(CarbonInterface $from): CarbonInterface
    {
        return match ($this->scheduleKind()) {
            'menit' => $from->copy()->addMinutes($this->schedule_every ?: 60)->startOfMinute(),
            'mingguan' => $this->nextClockTime($from, $this->schedule_day),
            default => $this->nextClockTime($from),
        };
    }

    /** When to run again after a scheduled run started at $from. */
    public function nextRunAfter(CarbonInterface $from): CarbonInterface
    {
        return match ($this->scheduleKind()) {
            'menit' => $from->copy()->addMinutes($this->schedule_every ?: 60)->startOfMinute(),
            'mingguan' => $this->nextClockTime($from->copy()->addWeeks($this->schedule_every ?: 1)->subDay(), $this->schedule_day),
            default => $this->nextClockTime($from),
        };
    }

    /** Next moment after $from that the local clock shows schedule_time (default 03:00), on $day if given. */
    private function nextClockTime(CarbonInterface $from, ?int $day = null): CarbonInterface
    {
        [$hour, $minute] = array_map('intval', explode(':', $this->schedule_time ?: '03:00'));
        $local = $from->copy()->setTimezone(self::TIMEZONE);
        // Reassign every step: the app may use immutable dates.
        $next = $local->copy()->setTime($hour, $minute);
        if ($day) {
            $next = $next->addDays(($day - $next->dayOfWeekIso + 7) % 7);
            if ($next->lte($local)) {
                $next = $next->addWeek();
            }
        } elseif ($next->lte($local)) {
            $next = $next->addDay();
        }

        return $next->setTimezone(config('app.timezone'));
    }

    /** Short Indonesian description of the schedule for the admin list. */
    public function scheduleLabel(): string
    {
        $time = $this->schedule_time ?: '03:00';
        $every = $this->schedule_every ?: 1;
        $day = self::DAYS[$this->schedule_day] ?? null;

        return match ($this->scheduleKind()) {
            'menit' => 'Setiap '.($this->schedule_every ?: 60).' menit',
            'mingguan' => match (true) {
                $day && $every === 1 => "Setiap {$day} pukul {$time}",
                (bool) $day => "Setiap {$every} minggu, hari {$day} pukul {$time}",
                default => "Setiap {$every} minggu pukul {$time}",
            },
            default => 'Setiap hari pukul '.$time,
        };
    }

    /**
     * @return HasMany<ScrapeRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(ScrapeRun::class);
    }

    /**
     * @return HasMany<Opportunity, $this>
     */
    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }
}
