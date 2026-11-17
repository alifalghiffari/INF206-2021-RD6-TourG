<?php

namespace App\Http\Controllers;

use App\Models\CourtSession;
use App\Models\GameInvitation;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $userId = $request->user()?->id;
        $next = $incoming = null;
        if ($userId) {
            $next = GameInvitation::with(['organizer', 'recipient'])
                ->where(fn ($query) => $query->where('organizer_id', $userId)->orWhere('recipient_id', $userId))
                ->where('status', GameInvitation::ACCEPTED)
                ->where(fn ($query) => $query->where('scheduled_at', '>=', now())->orWhere('alternate_at', '>=', now()))
                ->get()->filter(fn ($invitation) => $invitation->playAt()->isFuture())->sortBy(fn ($invitation) => $invitation->playAt())->first();

            $incoming = GameInvitation::with('organizer')->where('recipient_id', $userId)
                ->where('status', GameInvitation::PENDING)->latest('id')->first();
        }

        $sessions = CourtSession::upcoming()->open()->limit(2)->get();
        return view('index', compact('sessions', 'next', 'incoming'));
    }
}
