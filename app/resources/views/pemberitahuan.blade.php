@extends('layouts.tourg')
@section('title', 'Ajakan')

@section('content')
    <h1>Ajakan</h1>
    @include('tourg.errors')
    <div class="stack narrow">
        @forelse($invitations as $invitation)
            <article class="surface">
                <span class="eyebrow">{{ $invitation->statusLabel() }}</span>
                <h2>{{ $invitation->sport }} bersama {{ $invitation->organizer->name }}</h2>
                <p class="muted">{{ $invitation->playAt()->locale('id')->translatedFormat('l, d M · H.i') }} WIB · {{ $invitation->playLocation() }}</p>
                <a class="btn btn-outline-dark" href="{{ route('ajakan.show', $invitation) }}">{{ $invitation->status === 'pending' && $invitation->alternate_at ? 'Pilih jam main' : 'Lihat ajakan' }}</a>
            </article>
        @empty
            <p class="surface">Belum ada ajakan bermain yang masuk.</p>
        @endforelse
    </div>
    {{ $invitations->links() }}
@endsection
