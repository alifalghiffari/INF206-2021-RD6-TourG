@php($artKey = $artSport === 'Tennis' ? 'tennis' : 'badminton')
<div class="court-art">
    <img class="court-photo court-photo-{{ $artKey }}" src="{{ asset('tourg/'.$artKey.'.webp') }}" alt="" loading="lazy">
    <img class="sticker sport-sticker" src="{{ asset('tourg/sticker-'.$artKey.'.svg') }}" width="38" height="38" alt="">
    @if(!empty($compactCard) && isset($court))
        <span class="spot-count">{{ $court->remainingSpots() }} tempat</span>
    @endif
</div>
