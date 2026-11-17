@extends('layouts.tourg')
@section('title', $court->title)

@section('content')
    <h1>{{ $court->title }}</h1>
    <div class="detail-grid">
        <div class="stack">
            <article class="court-card court-detail">
                @include('courts.art', ['artSport' => $court->sport])
                <div class="court-card-copy">
                    <span class="eyebrow">{{ $court->sport }} · {{ $court->remainingSpots() }} tempat tersisa</span>
                    <h2>{{ $court->title }}</h2>
                    <p>{{ $court->scheduled_at->locale('id')->translatedFormat('l, d M · H.i') }} WIB · {{ $court->location }}</p>
                </div>
            </article>
            <div class="actions">
                @if(!$isHost && !$mine && $court->scheduled_at->isFuture() && $court->remainingSpots() > 0)
                    <form method="POST" action="{{ route('lapangan.join', $court) }}">@csrf
                        <button class="btn btn-primary" type="submit">Minta gabung</button>
                    </form>
                @elseif($mine?->status === 'pending')
                    <form method="POST" action="{{ route('lapangan.cancel', $court) }}">@csrf @method('DELETE')
                        <button class="btn btn-primary" type="submit">Batalkan permintaan</button>
                    </form>
                @endif
                <a class="btn btn-outline-dark" href="{{ route('lapangan') }}">Lihat sesi lain</a>
            </div>
            @if($mine)
                <p class="surface">{{ ['pending' => 'Menunggu jawaban penyelenggara.', 'accepted' => 'Kamu diterima. Sampai jumpa di lapangan!', 'declined' => 'Permintaan gabung tidak diterima.'][$mine->status] }}</p>
            @endif
        </div>
        <aside class="surface">
            <h2>Oleh {{ $court->host->name }}</h2>
            @if($court->notes)<p>{{ $court->notes }}</p>@endif
        </aside>
    </div>

    @if($isHost)
        <h2 class="mt-4">Permintaan gabung</h2>
        <div class="stack narrow">
            @forelse($requests as $entry)
                <article class="surface">
                    <h3>{{ $entry->user->name }}</h3>
                    <p>{{ ['pending' => 'Menunggu jawaban', 'accepted' => 'Diterima', 'declined' => 'Ditolak'][$entry->status] }}</p>
                    @if($entry->status === 'pending')
                        <form class="actions" method="POST" action="{{ route('lapangan.decide', [$court, $entry]) }}">@csrf
                            @if($court->remainingSpots() > 0 && $court->scheduled_at->isFuture())
                                <button name="response" value="accepted" class="btn btn-primary">Terima</button>
                            @endif
                            <button name="response" value="declined" class="btn btn-outline-dark">Tolak</button>
                        </form>
                    @endif
                </article>
            @empty
                <p>Belum ada permintaan.</p>
            @endforelse
            {{ $requests->links() }}
        </div>
    @endif
@endsection
