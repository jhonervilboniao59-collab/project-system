<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Services\QueueService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(private QueueService $queue)
    {
    }

    public function loginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $request->validate(['pin' => ['required', 'string']]);

        if (!hash_equals((string) config('queue_settings.admin_pin'), (string) $request->input('pin'))) {
            return back()->withErrors(['pin' => 'Wrong PIN.']);
        }

        $request->session()->regenerate();
        $request->session()->put('is_admin', true);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('is_admin');
        $request->session()->regenerate();

        return redirect()->route('admin.login');
    }

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function entries()
    {
        $entries = QueueEntry::today()->orderBy('queue_number')->get();

        return response()->json([
            'stats' => [
                'waiting' => $entries->where('status', QueueEntry::WAITING)->count(),
                'serving' => $entries->where('status', QueueEntry::CALLED)->count(),
                'done' => $entries->where('status', QueueEntry::DONE)->count(),
            ],
            'entries' => $entries->map(fn (QueueEntry $e) => [
                'id' => $e->id,
                'number' => $e->queue_number,
                'name' => $e->name,
                'phone' => $e->phone,
                'status' => $e->status,
                'joined_at' => $e->created_at->format('g:i A'),
            ])->values(),
        ]);
    }

    public function callNext()
    {
        $entry = $this->queue->callNext();

        return response()->json([
            'called' => $entry ? $entry->queue_number : null,
            'message' => $entry ? "Called #{$entry->queue_number} {$entry->name}" : 'Nobody is waiting.',
        ]);
    }

    public function walkIn(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        $entry = $this->queue->join(trim($data['name']), $data['phone'] ?? null, $data['email'] ?? null);

        return response()->json(['number' => $entry->queue_number]);
    }

    public function finish(QueueEntry $entry, string $action)
    {
        $status = [
            'done' => QueueEntry::DONE,
            'no-show' => QueueEntry::NO_SHOW,
            'cancel' => QueueEntry::CANCELLED,
        ][$action];

        $this->queue->finish($entry, $status);

        return response()->json(['ok' => true]);
    }
}
