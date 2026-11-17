@extends('layouts.tourg')
@section('title', 'Masuk')

@section('content')
    <section class="surface login-panel">
        <h1>Masuk ke TourG</h1>
        <form class="form-stack" method="POST" action="{{ route('proses_login') }}">
            @csrf
            @include('tourg.errors')
            <label>Username <input class="form-control" name="username" value="{{ old('username') }}" autocomplete="username" required maxlength="255"></label>
            <label>Kata sandi <input class="form-control" name="password" type="password" autocomplete="current-password" required></label>
            <button class="btn btn-primary" type="submit">Masuk</button>
        </form>
    </section>
@endsection
