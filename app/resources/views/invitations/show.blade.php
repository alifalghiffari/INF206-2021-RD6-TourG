@extends('layouts.tourg')
@section('title', 'Ajakan '.$invitation->sport)

@section('content')
    @php
        $isOrganizer = $invitation->organizer_id === auth()->id();
        $other = $isOrganizer ? $invitation->recipient : $invitation->organizer;
        $pending = $invitation->status === \App\Models\GameInvitation::PENDING;
        $accepted = $invitation->status === \App\Models\GameInvitation::ACCEPTED;
        $mine = $isOrganizer ? $invitation->organizer_choice : $invitation->recipient_choice;
        $theirs = $isOrganizer ? $invitation->recipient_choice : $invitation->organizer_choice;
        $confirming = $accepted && $isOrganizer && $invitation->backup_location && !$invitation->backup_active && request()->boolean('cadangan');
    @endphp

    <h1>{{ $confirming ? 'Aktifkan Rencana B?' : ($invitation->backup_active ? 'Pindah ke indoor' : ($accepted ? 'Jadwal terkunci' : ($pending && $invitation->alternate_at ? 'Pilih jam main' : 'Ajakan bermain'))) }}</h1>
    <p class="muted">{{ $isOrganizer ? 'Ajakan untuk '.$other->name : 'Ajakan dari '.$other->name }} · {{ $invitation->sport }}</p>
    @include('tourg.errors')
    <div class="detail-grid">
        <div class="stack">
            @if($pending && $invitation->alternate_at)
                @if($mine && $theirs && $mine !== $theirs)
                    <p class="surface blush-panel">Pilihan kalian berbeda. Ubah pilihan kalau kamu bisa main di jam yang lain.</p>
                @elseif($isOrganizer)
                    <p class="muted">Menunggu pilihan {{ $other->name }}.</p>
                @endif
                @foreach(['primary' => $invitation->scheduled_at, 'alternate' => $invitation->alternate_at] as $choice => $time)
                    <form @class(['surface', 'vote-option', 'navy-panel' => $choice === $mine]) method="POST" action="{{ route('ajakan.vote', $invitation) }}">@csrf
                        <span class="eyebrow">{{ $time->locale('id')->translatedFormat('l, d M') }}</span>
                        <h2>{{ $time->format('H.i') }} WIB</h2>
                        <p>{{ $theirs === $choice ? $other->name.' memilih jam ini.' : ($mine === $choice ? 'Pilihanmu saat ini.' : 'Belum dipilih.') }}</p>
                        @if($time->isFuture())
                            <button class="btn {{ $choice === $mine ? 'btn-outline-dark' : 'btn-primary' }}" name="choice" value="{{ $choice }}">{{ $choice === $mine ? 'Pilihanmu' : 'Pilih jam ini' }}</button>
                        @else
                            <span>Jam sudah lewat</span>
                        @endif
                    </form>
                @endforeach
            @else
                <section class="surface navy-panel">
                    @if($confirming)
                        <img class="sticker umbrella" src="{{ asset('tourg/sticker-umbrella.svg') }}" width="51" height="51" alt="">
                        <span class="eyebrow">Pindah ke</span>
                        <h2>{{ $invitation->backup_location }}</h2>
                    @else
                        <span class="eyebrow">{{ $invitation->statusLabel() }}</span>
                        <h2>{{ $invitation->playLocation() }}</h2>
                    @endif
                    <p>{{ $invitation->playAt()->locale('id')->translatedFormat('l, d M · H.i') }} WIB</p>
                </section>
            @endif

            @if($confirming)
                <div class="actions">
                    <a class="btn btn-outline-dark" href="{{ route('ajakan.show', $invitation) }}">Tetap di lokasi utama</a>
                    <form method="POST" action="{{ route('ajakan.backup', $invitation) }}">@csrf
                        <button class="btn btn-primary">Pindah ke lokasi cadangan</button>
                    </form>
                </div>
            @elseif($pending && !$isOrganizer)
                <form class="actions" method="POST" action="{{ route('pemberitahuan.respond', $invitation) }}">@csrf
                    @if(!$invitation->alternate_at && $invitation->scheduled_at->isFuture())
                        <button class="btn btn-primary" name="response" value="accepted">Terima</button>
                    @endif
                    <button class="btn btn-outline-dark" name="response" value="declined">Tolak ajakan</button>
                </form>
            @endif
        </div>
        <aside class="stack">
            @if($confirming)
                <section class="surface blush-panel"><h2>Agenda kedua pemain diperbarui</h2><p>Jam main tetap sama.</p></section>
            @else
                <section class="surface">
                    <span class="eyebrow">{{ $invitation->backup_active ? 'Lokasi sebelumnya' : 'Lokasi utama' }}</span>
                    <h2>{{ $invitation->location }}</h2>
                </section>
                @if($invitation->backup_location)
                    <section class="surface blush-panel">
                        <img class="sticker umbrella" src="{{ asset('tourg/sticker-umbrella.svg') }}" width="51" height="51" alt="">
                        <span class="eyebrow">Rencana B</span>
                        <h2>{{ $invitation->backup_location }}</h2>
                        <p>{{ $invitation->backup_active ? 'Lokasi cadangan aktif.' : 'Aktif jika pengajak memindahkan sesi.' }}</p>
                        @if($isOrganizer && $accepted && !$invitation->backup_active && $invitation->playAt()->isFuture())
                            <a class="btn btn-primary mt-2" href="{{ route('ajakan.show', [$invitation, 'cadangan' => 1]) }}">Aktifkan Rencana B</a>
                        @endif
                    </section>
                @endif
            @endif
        </aside>
    </div>
    <a class="btn btn-outline-dark mt-3" href="{{ route('aktivitas') }}">Lihat agenda</a>
@endsection
