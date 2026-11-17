<?php

namespace App\Http\Controllers;

use App\Models\GameInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvitationPlanController extends Controller
{
    public function show(Request $request, GameInvitation $invitation)
    {
        $this->authorizeParticipant($request, $invitation);

        return view('invitations.show', ['invitation' => $invitation->load(['organizer', 'recipient'])]);
    }

    public function vote(Request $request, GameInvitation $invitation)
    {
        $this->authorizeParticipant($request, $invitation);
        $data = $request->validate(['choice' => ['required', Rule::in(['primary', 'alternate'])]]);
        $column = $invitation->organizer_id === $request->user()->id ? 'organizer_choice' : 'recipient_choice';
        $date = $data['choice'] === 'primary' ? 'scheduled_at' : 'alternate_at';

        $matched = DB::transaction(function () use ($invitation, $column, $data, $date) {
            $updated = GameInvitation::whereKey($invitation->id)->where('status', GameInvitation::PENDING)
                ->whereNotNull('alternate_at')->where($date, '>', now())->update([$column => $data['choice']]);

            if (!$updated) {
                throw ValidationException::withMessages(['choice' => 'Pilihan ini sudah lewat atau ajakan sudah selesai.']);
            }

            return GameInvitation::whereKey($invitation->id)->whereColumn('organizer_choice', 'recipient_choice')
                ->update(['status' => GameInvitation::ACCEPTED]) > 0;
        }, 3);

        return back()->with('status', $matched ? 'Jadwal terkunci.' : 'Pilihan jam tersimpan.');
    }

    public function backup(Request $request, GameInvitation $invitation)
    {
        abort_unless($invitation->organizer_id === $request->user()->id, 403);

        $updated = GameInvitation::whereKey($invitation->id)->where('status', GameInvitation::ACCEPTED)
            ->whereNotNull('backup_location')->where('backup_active', false)
            ->where($invitation->recipient_choice === 'alternate' ? 'alternate_at' : 'scheduled_at', '>', now())
            ->update(['backup_active' => true]);

        abort_unless($updated, 409, 'Lokasi cadangan tidak tersedia untuk sesi ini.');

        return back()->with('status', 'Lokasi dipindah ke Rencana B. Jam main tetap sama.');
    }

    private function authorizeParticipant(Request $request, GameInvitation $invitation): void
    {
        abort_unless(in_array($request->user()->id, [$invitation->organizer_id, $invitation->recipient_id], true), 403);
    }
}
