@extends('layouts.tourg')
@section('title', 'Buat ajakan')

@section('content')
    <h1>Buat ajakan</h1>
    <div class="detail-grid">
        <form class="surface form-stack" method="POST" action="{{ route('permainan.store') }}">
            @csrf
            @include('tourg.errors')
            <fieldset class="sport-picker">
                <legend class="visually-hidden">Olahraga</legend>
                @foreach($sports as $sport)
                    <div>
                        <input class="visually-hidden" type="radio" name="sport" id="sport-{{ $loop->index }}" value="{{ $sport }}"
                               @checked(old('sport', $selectedSport ?: $sports[0]) === $sport) required>
                        <label for="sport-{{ $loop->index }}">{{ $sport }}</label>
                    </div>
                @endforeach
            </fieldset>
            <label>Username teman <input class="form-control" name="username" value="{{ old('username') }}" required maxlength="255"></label>

            <fieldset>
                <legend class="eyebrow">Usulkan dua waktu · {{ config('app.timezone') }}</legend>
                <label>Jam pertama <input class="form-control" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" required></label>
                <label>Jam kedua (opsional) <input class="form-control" name="alternate_at" type="datetime-local" value="{{ old('alternate_at') }}"></label>
                <label>Pilihanmu <select class="form-select" name="organizer_choice">
                    <option value="primary" @selected(old('organizer_choice') === 'primary')>Jam pertama</option>
                    <option value="alternate" @selected(old('organizer_choice') === 'alternate')>Jam kedua</option>
                </select></label>
            </fieldset>

            <label>Lokasi utama <input class="form-control" name="location" value="{{ old('location') }}" required maxlength="255"></label>
            <label>Lokasi cadangan (opsional) <input class="form-control" name="backup_location" value="{{ old('backup_location') }}" maxlength="255"></label>
            <button class="btn btn-primary" type="submit">Kirim ajakan</button>
        </form>
        <aside class="surface navy-panel">
            <span class="eyebrow">Ringkasan ajakan</span>
            <h2>Ajak teman bermain</h2>
            <p>Jika kalian memilih jam yang sama, jadwal langsung masuk Agenda.</p>
            <p>Kalau lokasi utama tidak bisa dipakai, kamu bisa pindah ke lokasi cadangan dengan jam yang sama.</p>
        </aside>
    </div>
@endsection
