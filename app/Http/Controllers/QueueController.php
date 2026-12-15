<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Services\QueueService;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function __construct(private QueueService $queue)
    {
    }

    public function create(Request $request)
    {
        $waiting = QueueEntry::today()->waiting()->count();

        // If the signed-in customer is already in today's line, show their place instead of the join button
        $myEntry = null;
        if ($user = $request->user()) {
            $myEntry = QueueEntry::today()
                ->where('user_id', $user->id)
                ->whereIn('status', [QueueEntry::WAITING, QueueEntry::CALLED])
                ->first();
        }

        return view('join', [
            'waiting' => $waiting,
            'eta' => QueueEntry::estimateMinutes($waiting),
            'nowServing' => QueueEntry::today()->where('status', QueueEntry::CALLED)->max('queue_number'),
            'myEntry' => $myEntry,
        ]);
    }

    /** Join the queue using the signed-in account's name, email and phone. */
    public function store(Request $request)
    {
        $user = $request->user();

        $entry = $this->queue->join($user->name, $user->phone, $user->email, $user->id);

        return redirect()->route('queue.status', $entry->token);
    }

    public function status(string $token)
    {
        $entry = QueueEntry::where('token', $token)->firstOrFail();

        return view('status', [
            'entry' => $entry,
            'data' => $this->queue->statusPayload($entry),
        ]);
    }

    public function statusJson(string $token)
    {
        $entry = QueueEntry::where('token', $token)->firstOrFail();

        return response()->json($this->queue->statusPayload($entry));
    }

    public function cancel(string $token)
    {
        $entry = QueueEntry::where('token', $token)->firstOrFail();
        $this->queue->finish($entry, QueueEntry::CANCELLED);

        return redirect()->route('queue.status', $token);
    }

    /** Public summary, handy for a TV screen in the shop. */
    public function summary()
    {
        $waiting = QueueEntry::today()->waiting()->count();

        return response()->json([
            'waiting' => $waiting,
            'now_serving' => QueueEntry::today()->where('status', QueueEntry::CALLED)->max('queue_number'),
            'est_minutes_for_new_customer' => QueueEntry::estimateMinutes($waiting),
        ]);
    }
}
