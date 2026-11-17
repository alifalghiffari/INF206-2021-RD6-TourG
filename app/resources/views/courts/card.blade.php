<a class="court-card" href="{{ route('lapangan.show', $court) }}">
    @include('courts.art', ['artSport' => $court->sport])
    <div class="court-card-copy">
        @empty($compactCard)
            <div class="card-kicker"><span class="eyebrow">{{ $court->sport }}</span><strong>{{ $court->remainingSpots() }} tempat tersisa</strong></div>
        @endempty
        <h3>{{ $court->title }}</h3>
        <p>{{ $court->scheduled_at->locale('id')->translatedFormat('D, d M') }} · {{ $court->scheduled_at->format('H.i') }} WIB</p>
        <p>{{ $court->location }}</p>
    </div>
</a>
