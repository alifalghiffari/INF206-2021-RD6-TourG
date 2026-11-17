<?php

namespace App\Http\Controllers;

use App\Models\GameInvitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PemberitahuanController extends Controller
{
    public function index(Request $request): View
    {
        $invitations = GameInvitation::with('organizer')
            ->where('recipient_id', $request->user()->id)
            ->latest('id')
            ->paginate(15);

        return view('pemberitahuan', compact('invitations'));
    }

    public function respond(Request $request, GameInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->recipient_id === $request->user()->id, 403);

        $data = $request->validate([
            'response' => ['required', Rule::in([GameInvitation::ACCEPTED, GameInvitation::DECLINED])],
        ]);

        if ($data['response'] === GameInvitation::ACCEPTED && $invitation->status === GameInvitation::PENDING) {
            if ($invitation->alternate_at) {
                return redirect()->route('ajakan.show', $invitation);
            }
            abort_if($invitation->scheduled_at->isPast(), 409, 'Jadwal sudah lewat.');
        }

        $updated = GameInvitation::whereKey($invitation->id)
            ->where('recipient_id', $request->user()->id)
            ->where('status', GameInvitation::PENDING)
            ->update(['status' => $data['response']]);

        $message = $updated
            ? 'Jawaban untuk ajakan bermain tersimpan.'
            : 'Ajakan ini sudah dijawab.';

        return redirect()->route('pemberitahuan')->with('status', $message);
    }
}
