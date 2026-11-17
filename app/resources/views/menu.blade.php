@extends('layouts.tourg')

@section('title', 'Pilih olahraga')

@section('content')
    <h1 class="mb-4">Pilih olahraga</h1>
    <div class="row row-cols-1 row-cols-sm-2 g-4">
        @foreach ([
            'Tennis' => 'healthy-life-sport-concept-sneakers-with-tennis-balls-towel-bottle-water-bright-blue-background-copy-space.jpg',
            'Badminton' => 'modern-sport-composition-with-badminton-elements.jpg',
        ] as $sport => $image)
            <div class="col">
                <div class="card h-100">
                    <img class="card-img-top object-fit-cover" height="210" src="{{ asset('images/'.$image) }}" alt="">
                    <div class="card-body">
                        <h2 class="h5 card-title">{{ $sport }}</h2>
                        <a class="btn btn-danger" href="{{ route('permainan', ['sport' => $sport]) }}">
                            Pilih {{ $sport }}
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
