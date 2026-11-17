@extends('layouts.tourg')
@section('title', 'Lapangan Terbuka')

@section('content')
    <div class="catalog-banner">
        <h1 class="display-type">Lapangan Terbuka</h1>
        <p>Temukan sesi yang masih punya tempat.</p>
    </div>
    <nav class="actions filter-bar" aria-label="Filter olahraga">
        @foreach(['' => 'Semua', 'Tennis' => 'Tennis', 'Badminton' => 'Badminton'] as $key => $label)
            <a href="{{ route('lapangan', $key ? ['sport' => $key] : []) }}"
               @class(['btn', 'btn-navy' => ($filter ?? '') === $key, 'btn-outline-dark' => ($filter ?? '') !== $key])
               @if(($filter ?? '') === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if($sessions->isEmpty())
        <p class="surface">Belum ada sesi {{ in_array($filter, ['Tennis', 'Badminton'], true) ? $filter.' ' : '' }}yang punya tempat.</p>
    @else
        <div class="court-grid">
            @foreach($sessions as $court)
                @include('courts.card')
            @endforeach
        </div>
        {{ $sessions->links() }}
    @endif

    <a class="btn btn-primary mt-3" href="{{ route('lapangan.create') }}">Buka slot</a>
    @if($mine && $mine->isNotEmpty())
        <h2 class="mt-4">Slot saya</h2>
        <div class="stack narrow">
            @foreach($mine as $court)
                <a class="surface row-link" href="{{ route('lapangan.show', $court) }}">
                    <strong>{{ $court->title }}</strong>
                    <span>{{ $court->scheduled_at->locale('id')->translatedFormat('l, d M · H.i') }} WIB · {{ $court->remainingSpots() }} tempat tersisa</span>
                </a>
            @endforeach
        </div>
        {{ $mine->appends(request()->except('mine'))->links() }}
    @endif
@endsection
