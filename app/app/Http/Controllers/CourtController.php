<?php

namespace App\Http\Controllers;

use App\Models\CourtSession;
use App\Models\GameInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourtController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('sport');
        $sessions = CourtSession::upcoming()->open()
            ->when(in_array($filter, GameInvitation::SPORTS, true), fn ($query) => $query->where('sport', $filter))
            ->paginate(12)->withQueryString();

        $mine = $request->user() ? CourtSession::query()->where('host_id', $request->user()->id)
            ->latest('scheduled_at')->paginate(8, ['*'], 'mine') : null;

        return view('courts.index', compact('sessions', 'filter', 'mine'));
    }

    public function create()
    {
        return view('courts.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'sport' => ['required', Rule::in(GameInvitation::SPORTS)],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'spots' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $court = CourtSession::create($data + ['host_id' => $request->user()->id]);

        return redirect()->route('lapangan.show', $court)->with('status', 'Slot kamu sudah terbit.');
    }

    public function show(Request $request, CourtSession $court)
    {
        $isHost = $request->user()?->id === $court->host_id;
        $mine = $request->user() ? $court->requests()->where('user_id', $request->user()->id)->first() : null;
        $requests = $isHost ? $court->requests()->with('user')->latest()->paginate(15) : collect();

        return view('courts.show', compact('court', 'isHost', 'mine', 'requests'));
    }

    public function join(Request $request, CourtSession $court)
    {
        abort_if($court->host_id === $request->user()->id, 403);
        abort_if($court->scheduled_at->isPast() || $court->remainingSpots() <= 0, 409);

        $court->requests()->firstOrCreate(['user_id' => $request->user()->id]);
        return back()->with('status', 'Permintaan gabung tercatat.');
    }

    public function cancel(Request $request, CourtSession $court)
    {
        $deleted = $court->requests()->where('user_id', $request->user()->id)->where('status', 'pending')->delete();
        return back()->with('status', $deleted ? 'Permintaan dibatalkan.' : 'Tidak ada permintaan menunggu yang bisa dibatalkan.');
    }

    public function decide(Request $request, CourtSession $court, int $entry)
    {
        abort_unless($court->host_id === $request->user()->id, 403);
        $data = $request->validate(['response' => ['required', Rule::in(['accepted', 'declined'])]]);

        DB::transaction(function () use ($court, $entry, $data) {
            if ($data['response'] === 'accepted') {
                $reserved = CourtSession::whereKey($court->id)->where('scheduled_at', '>', now())
                    ->whereColumn('spots_taken', '<', 'spots')->increment('spots_taken');
                abort_unless($reserved, 409, 'Sesi sudah penuh atau sudah dimulai.');
            }

            $changed = $court->requests()->whereKey($entry)->where('status', 'pending')
                ->update(['status' => $data['response']]);
            abort_unless($changed, 409, 'Permintaan sudah dijawab atau dibatalkan.');
        }, 3);

        return back()->with('status', 'Jawaban untuk permintaan gabung tersimpan.');
    }
}
