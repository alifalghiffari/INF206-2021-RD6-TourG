<?php

namespace App\Http\Controllers;

use App\Models\GameInvitation;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermainanController extends Controller
{
    public function create(Request $request): View
    {
        return view('permainan', [
            'sports' => GameInvitation::SPORTS,
            'selectedSport' => $request->query('sport'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sport' => ['required', Rule::in(GameInvitation::SPORTS)],
            'username' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'alternate_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:now', 'different:scheduled_at'],
            'backup_location' => ['nullable', 'string', 'max:255', 'different:location'],
            'organizer_choice' => ['nullable', Rule::in(['primary', 'alternate'])],
        ]);

        if (($data['organizer_choice'] ?? 'primary') === 'alternate' && empty($data['alternate_at'])) {
            throw ValidationException::withMessages(['alternate_at' => 'Isi pilihan jam kedua terlebih dahulu.']);
        }

        $recipient = User::where('username', $data['username'])->first();

        if ($recipient === null || $recipient->is($request->user())) {
            throw ValidationException::withMessages([
                'username' => 'Pilih username pengguna lain yang terdaftar.',
            ]);
        }

        $invitation = GameInvitation::firstOrCreate([
            'organizer_id' => $request->user()->id,
            'recipient_id' => $recipient->id,
            'sport' => $data['sport'],
            'scheduled_at' => str_replace('T', ' ', $data['scheduled_at']).':00',
            'location' => $data['location'],
        ], [
            'alternate_at' => $data['alternate_at'] ?? null,
            'backup_location' => $data['backup_location'] ?? null,
            'organizer_choice' => $data['organizer_choice'] ?? 'primary',
        ]);

        $message = $invitation->wasRecentlyCreated
            ? 'Ajakan bermain dikirim.'
            : 'Ajakan ini sudah dikirim.';

        return redirect()->route($invitation->alternate_at || $invitation->backup_location ? 'ajakan.show' : 'aktivitas',
            $invitation->alternate_at || $invitation->backup_location ? [$invitation] : []
        )->with('status', $message);
    }
}
