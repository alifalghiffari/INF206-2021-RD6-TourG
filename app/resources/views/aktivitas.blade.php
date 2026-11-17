@extends('layouts.tourg')
@section('title', 'Agenda')

@section('content')
    <h1>Agenda</h1>
    <div class="stack narrow">
        @forelse($invitations as $invitation)
            <a class="surface row-link" href="{{ route('ajakan.show', $invitation) }}">
                <strong>{{ $invitation->playAt()->locale('id')->translatedFormat('l') }} · {{ $invitation->sport }} <span aria-hidden="true">→</span></strong>
                <span>{{ $invitation->playAt()->locale('id')->translatedFormat('d M · H.i') }} WIB · {{ $invitation->playLocation() }}</span>
                <span>{{ $invitation->statusLabel() }}{{ $invitation->backup_active ? ' · Rencana B aktif' : '' }}</span>
            </a>
        @empty
            @if($legacyGames->isEmpty())<p class="surface">Belum ada aktivitas.</p>@endif
        @endforelse
    </div>
    {{ $invitations->links() }}

    @if($legacyGames->isNotEmpty())
        <h2 class="mt-4">Riwayat permainan lama</h2>
        <ul class="stack narrow list-unstyled">
            @foreach($legacyGames as $game)
                <li class="surface">{{ $game->Teman }} · {{ $game->Jadwal }} · {{ $game->Lokasi }}</li>
            @endforeach
        </ul>
    @endif
    {{ $legacyGames->links() }}
    <a class="btn btn-primary mt-3" href="{{ route('permainan') }}">Buat ajakan</a>
@endsection
