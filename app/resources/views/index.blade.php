@extends('layouts.tourg')
@section('title', 'Beranda')

@section('content')
    <section class="poster" aria-labelledby="poster-title">
        <img class="poster-photo" src="{{ asset('tourg/hero.webp') }}" alt="" fetchpriority="high">
        <img class="sticker poster-sticker" src="{{ asset('tourg/sticker-court.svg') }}" width="52" height="52" alt="">
        <div class="poster-copy">
            <span class="eyebrow">Tennis / Badminton</span>
            <h1 class="display-type" id="poster-title">Main <span>bareng.</span></h1>
            <p>Sepakati jam main dan siapkan lapangan cadangan.</p>
            <a href="{{ route('permainan') }}" class="btn btn-pink">Buat ajakan</a>
        </div>
    </section>

    <div class="quick-grid">
        <a class="quick quick-schedule" href="{{ $next ? route('ajakan.show', $next) : route('aktivitas') }}">
            <div>
                <span class="eyebrow">Jadwal terdekat</span>
                <strong class="quick-time">{{ $next ? $next->playAt()->format('H.i').' WIB' : 'Agenda' }}</strong>
            </div>
            <div class="quick-details">
                <strong>{{ $next ? $next->sport.' bersama '.($next->organizer_id === auth()->id() ? $next->recipient->name : $next->organizer->name) : 'Belum ada jadwal main' }}</strong>
                <span>{{ $next ? $next->playAt()->locale('id')->translatedFormat('l, d M').' · '.$next->playLocation() : 'Lihat agenda' }} <span aria-hidden="true">→</span></span>
            </div>
        </a>
        <a class="quick quick-inbox" href="{{ $incoming ? route('ajakan.show', $incoming) : route('pemberitahuan') }}">
            <span class="eyebrow">{{ $incoming ? 'Perlu jawaban' : 'Ajakan' }}</span>
            <strong>{{ $incoming ? 'Ajakan dari '.$incoming->organizer->name : 'Kotak ajakan' }}</strong>
            <span>{{ $incoming?->alternate_at ? 'Pilih jam main' : 'Lihat ajakan' }} <span aria-hidden="true">→</span></span>
        </a>
    </div>

    <section aria-labelledby="courts-title" class="home-courts">
        <div class="section-title">
            <h2 id="courts-title" class="display-type">Lapangan Terbuka</h2>
            <a href="{{ route('lapangan') }}" class="btn btn-outline-dark">Lihat semua</a>
        </div>
        @if($sessions->isNotEmpty())
            <div class="court-grid">
                @foreach($sessions as $court)
                    @include('courts.card', ['compactCard' => true])
                @endforeach
            </div>
        @else
            <div class="court-grid">
                @foreach(\App\Models\GameInvitation::SPORTS as $sport)
                    <a class="court-card" href="{{ route('lapangan', ['sport' => $sport]) }}">
                        @include('courts.art', ['artSport' => $sport])
                        <div class="court-card-copy">
                            <h3>{{ $sport }}</h3>
                            <p>Cek sesi yang tersedia</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
