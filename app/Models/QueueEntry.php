<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueEntry extends Model
{
    public const WAITING = 'waiting';
    public const CALLED = 'called';
    public const DONE = 'done';
    public const NO_SHOW = 'no_show';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'queue_date', 'queue_number', 'user_id', 'name', 'phone', 'email', 'token',
        'status', 'notified_at', 'called_at', 'finished_at',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
        'called_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->where('queue_date', today()->toDateString());
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', self::WAITING);
    }

    /** People still waiting who joined before this customer. */
    public function aheadCount(): int
    {
        if ($this->status !== self::WAITING) {
            return 0;
        }

        return static::query()
            ->where('queue_date', $this->getRawOriginal('queue_date'))
            ->where('status', self::WAITING)
            ->where('queue_number', '<', $this->queue_number)
            ->count();
    }

    /** Rough estimate in minutes: people ahead, split across servers, times average service time. */
    public static function estimateMinutes(int $ahead): int
    {
        $servers = config('queue_settings.servers');
        $avg = config('queue_settings.avg_minutes');

        return (int) (ceil($ahead / $servers) * $avg);
    }
}
