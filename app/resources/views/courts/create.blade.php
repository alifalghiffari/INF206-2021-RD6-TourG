@extends('layouts.tourg')
@section('title', 'Buka slot')

@section('content')
    <h1>Buka slot</h1>
    <p class="muted">Isi tempat yang masih kosong di sesi mainmu.</p>
    <form class="surface narrow form-stack" method="POST" action="{{ route('lapangan.store') }}">
        @csrf
        @include('tourg.errors')
        <label>Nama sesi <input class="form-control" name="title" value="{{ old('title') }}" required maxlength="80"></label>
        <label>Olahraga <select class="form-select" name="sport" required>
            @foreach(\App\Models\GameInvitation::SPORTS as $sport)
                <option @selected(old('sport') === $sport)>{{ $sport }}</option>
            @endforeach
        </select></label>
        <label>Waktu ({{ config('app.timezone') }}) <input class="form-control" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" required></label>
        <label>Lokasi <input class="form-control" name="location" value="{{ old('location') }}" required maxlength="255"></label>
        <label>Tempat tersedia <input class="form-control" name="spots" type="number" value="{{ old('spots', 1) }}" min="1" max="20" required></label>
        <label>Catatan untuk pemain <textarea class="form-control" name="notes" maxlength="500" rows="2">{{ old('notes') }}</textarea></label>
        <button class="btn btn-primary" type="submit">Buka slot</button>
    </form>
@endsection
