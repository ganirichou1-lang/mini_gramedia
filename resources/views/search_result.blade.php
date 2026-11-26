@extends('layout.app')

@section('content')
    <div class="container py-4">
        <h2>Hasil Pencarian: {{ $query }}</h2>

        <div class="row mt-3">
            @forelse ($books as $book)
                <div class="col-md-4 mb-3">
                    <div class="card d-flex flex-column h-100">
                        <div class="row row-0 flex-fill">
                            <div class="col-4" style="min-height: 150px; background-color: #f1f3f5; border-radius: 8px 0 0 8px; overflow: hidden;">
                                <img src="{{ $book->cover_url }}" class="w-100 h-100 object-cover"
                                    alt="{{ $book->title }}">
                            </div>
                            <div class="col">
                                <div class="card-body h-full d-flex flex-column">
                                    <div class="text-secondary">
                                        {{ $book->writer }}
                                        <br><a href="{{ route('books.show', $book) }}"
                                            class="text-dark fw-bold text-decoration-none">{{ $book->title }}</a>
                                    </div>
                                    <div class="d-flex align-items-center pt-4 mt-auto">
                                        <h3 class="{{ $book->price == 0 ? 'text-success' : '' }} fw-bold">
                                            {{ $book->price == 0 ? 'Gratis' : 'Rp ' . number_format($book->price, 0, ',', '.') }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
            <p>Tidak ada hasil yang ditemukan.</p>
        @endforelse
        </div>
    </div>
@endsection
