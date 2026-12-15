<?php

namespace App\Services;

use App\Models\QueueEntry;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QueueService
{
    public function __construct(private Notifier $notifier)
    {
    }

    /**
     * Add a customer to today's queue and return their entry.
     * A signed-in customer who is already waiting just gets their existing entry back.
     */
    public function join(string $name, ?string $phone, ?string $email = null, ?int $userId = null): QueueEntry
    {
        $entry = null;
        $created = false;

        // Two people tapping "Join" at the same moment can collide on the number; retry if so
        for ($attempt = 1; $attempt <= 3 && !$entry; $attempt++) {
            try {
                [$entry, $created] = DB::transaction(function () use ($name, $phone, $email, $userId) {
                    $today = today()->toDateString();
                    $last = QueueEntry::where('queue_date', $today)->lockForUpdate()->max('queue_number');

                    if ($userId) {
                        $existing = QueueEntry::today()
                            ->where('user_id', $userId)
                            ->whereIn('status', [QueueEntry::WAITING, QueueEntry::CALLED])
                            ->first();

                        if ($existing) {
                            return [$existing, false];
                        }
                    }

                    return [QueueEntry::create([
                        'queue_date' => $today,
                        'queue_number' => ($last ?? 0) + 1,
                        'user_id' => $userId,
                        'name' => $name,
                        'phone' => $phone,
                        'email' => $email,
                        'token' => Str::random(32),
                        'status' => QueueEntry::WAITING,
                    ]), true];
                });
            } catch (QueryException $e) {
                if ($attempt === 3) {
                    throw $e;
                }
            }
        }

        if (!$created) {
            return $entry;
        }

        $ahead = $entry->aheadCount();
        $eta = QueueEntry::estimateMinutes($ahead);

        $this->notifier->send(
            $entry,
            "Your queue number is #{$entry->queue_number}",
            sprintf(
                '%s: your queue number is #%d. %d ahead of you (about %d min). Track it live: %s',
                config('queue_settings.shop_name'),
                $entry->queue_number,
                $ahead,
                $eta,
                route('queue.status', $entry->token)
            )
        );

        // The join message already told them their position, so skip a duplicate "almost your turn" message
        if ($ahead <= config('queue_settings.notify_when_ahead')) {
            $entry->update(['notified_at' => now()]);
        }

        return $entry;
    }

    /** Call the next waiting customer. Returns null when nobody is waiting. */
    public function callNext(): ?QueueEntry
    {
        $entry = DB::transaction(function () {
            $next = QueueEntry::today()->waiting()->orderBy('queue_number')->lockForUpdate()->first();

            if ($next) {
                $next->update(['status' => QueueEntry::CALLED, 'called_at' => now()]);
            }

            return $next;
        });

        if ($entry) {
            $this->notifier->send(
                $entry,
                "It's your turn! Queue #{$entry->queue_number}",
                sprintf(
                    '%s: it\'s your turn! Queue #%d, please come in now.',
                    config('queue_settings.shop_name'),
                    $entry->queue_number
                )
            );
        }

        $this->notifyUpcoming();

        return $entry;
    }

    /** Close an entry as done / no_show / cancelled. */
    public function finish(QueueEntry $entry, string $status): QueueEntry
    {
        if (in_array($entry->status, [QueueEntry::WAITING, QueueEntry::CALLED], true)) {
            $entry->update(['status' => $status, 'finished_at' => now()]);
            $this->notifyUpcoming();
        }

        return $entry->fresh();
    }

    /** Message everyone who is now close to the front and has not been told yet. */
    public function notifyUpcoming(): void
    {
        $threshold = config('queue_settings.notify_when_ahead');

        $waiting = QueueEntry::today()->waiting()->orderBy('queue_number')->get();

        foreach ($waiting as $ahead => $entry) {
            if ($ahead > $threshold) {
                break;
            }

            if ($entry->notified_at === null && ($entry->phone || $entry->email)) {
                if ($ahead === 0) {
                    $subject = "You're next! Queue #{$entry->queue_number}";
                    $text = sprintf(
                        '%s: you are NEXT! Queue #%d is next in line. Please head back to the shop now.',
                        config('queue_settings.shop_name'),
                        $entry->queue_number
                    );
                } else {
                    $subject = "Almost your turn! Queue #{$entry->queue_number}";
                    $text = sprintf(
                        '%s: almost your turn! Queue #%d has %d ahead. Please head back now.',
                        config('queue_settings.shop_name'),
                        $entry->queue_number,
                        $ahead
                    );
                }

                $this->notifier->send($entry, $subject, $text);
                $entry->update(['notified_at' => now()]);
            }
        }
    }

    /** Data shown on the customer's status page (also returned as JSON). */
    public function statusPayload(QueueEntry $entry): array
    {
        $ahead = $entry->aheadCount();

        return [
            'number' => $entry->queue_number,
            'name' => $entry->name,
            'status' => $entry->status,
            'ahead' => $ahead,
            'est_minutes' => QueueEntry::estimateMinutes($ahead),
            'now_serving' => QueueEntry::today()->where('status', QueueEntry::CALLED)->max('queue_number'),
        ];
    }
}
