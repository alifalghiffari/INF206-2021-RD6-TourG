<?php

namespace App\Http\Controllers;

use App\Models\GameInvitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $invitations = GameInvitation::with(['organizer', 'recipient'])
            ->where('organizer_id', $userId)
            ->orWhere('recipient_id', $userId)
            ->latest('id')
            ->paginate(15);

        // Permainan lama menyimpan nama teman dan jadwal sebagai teks bebas.
        $legacyGames = DB::table('games')->where('id_user', $userId)
            ->orderBy('Jadwal')
            ->orderBy('Teman')
            ->paginate(15, ['*'], 'riwayat');

        return view('aktivitas', [
            'invitations' => $invitations->withQueryString(),
            'legacyGames' => $legacyGames->withQueryString(),
        ]);
    }
}
