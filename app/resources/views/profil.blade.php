@extends('layouts.tourg')
@section('title', 'Profil')

@section('content')
    <h1>Profil</h1>
    <section class="surface narrow">
        <h2>{{ auth()->user()->name }}</h2>
        <hr>
        <dl class="mb-0">
            <dt class="eyebrow mb-2">Username</dt><dd>{{ auth()->user()->username }}</dd>
            <dt class="eyebrow mb-2">Email</dt><dd class="mb-0">{{ auth()->user()->email }}</dd>
        </dl>
    </section>
    @if(strtolower(auth()->user()->level) === 'admin')
        <a class="btn btn-primary mt-3" href="{{ route('admin') }}">Panel admin</a>
    @endif
    <form method="POST" class="mt-3" action="{{ route('logout') }}">@csrf
        <button type="submit" class="btn btn-outline-dark">Keluar</button>
    </form>
@endsection
