<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One scraper run: when it started, how it ended, and why it failed.
 *
 * @property int $id
 * @property int $scrape_source_id
 * @property string $trigger
 * @property string $status
 * @property int $item_count
 * @property int $new_count
 * @property string|null $error_type
 * @property string|null $error
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 */
#[Fillable(['scrape_source_id', 'trigger', 'status', 'item_count', 'new_count', 'error_type', 'error', 'started_at', 'finished_at'])]
class ScrapeRun extends Model
{
    use MassPrunable;

    public $timestamps = false;

    /** Statuses of a run that has not finished yet. */
    public const ACTIVE = ['antre', 'berjalan'];

    /** A queued or running row older than this is a leftover from a crashed worker, not live work. */
    public const STALE_MINUTES = 60;

    /**
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE)->where('started_at', '>=', now()->subMinutes(self::STALE_MINUTES));
    }

    /** History older than this is pruned daily. */
    public const KEEP_DAYS = 90;

    protected function casts(): array
    {
        return [
            'item_count' => 'integer',
            'new_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('started_at', '<', now()->subDays(self::KEEP_DAYS));
    }

    /**
     * @return BelongsTo<ScrapeSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ScrapeSource::class, 'scrape_source_id');
    }
}
