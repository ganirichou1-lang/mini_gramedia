@extends('layout.app')

@section('content')
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <h1 class="mb-1">{{ $category ? 'Buku Kategori: ' . $category->name : 'Semua Buku' }}</h1>
                <p class="text-secondary mb-0">Temukan buku berdasarkan judul atau nama penulis.</p>
            </div>

            <form method="GET" action="{{ url()->current() }}" class="row g-2">
                <div class="col-12 col-md">
                    <label for="book-search" class="visually-hidden">Cari judul atau penulis</label>
                    <input
                        id="book-search"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Cari judul atau penulis..."
                    >
                </div>
                <div class="col-12 col-md-auto">
                    <label for="book-sort" class="visually-hidden">Urutkan buku</label>
                    <select id="book-sort" name="sort" class="form-select" onchange="this.form.submit()">
                        <option value="latest" @selected($sort === 'latest')>Buku terbaru</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Harga termurah</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Harga termahal</option>
                    </select>
                </div>
            </form>
        </div>

        <div class="row g-4 mt-2">
            @forelse ($books as $book)
                <div class="col-md-4">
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
                                        <h3 class="fw-bold {{ $book->price == 0 ? 'text-success' : 'text-primary' }}">
                                            {{ $book->price == 0 ? 'Gratis' : 'Rp ' . number_format($book->price, 0, ',', '.') }}
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-center text-secondary">
                        {{ $search !== '' ? 'Tidak ada buku yang cocok dengan pencarian Anda.' : ($category ? 'Belum ada buku di kategori ini.' : 'Belum ada buku yang tersedia.') }}
                    </p>
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $books->links() }}
        </div>

    </div>
@endsection
