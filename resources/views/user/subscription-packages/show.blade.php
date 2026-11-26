@extends('layout.app')

@section('content')
    <div class="container py-4">
        {{-- Navigasi kembali ke halaman utama. --}}
        <a href="{{ route('home') }}" class="btn btn-outline-secondary mb-4">
            <i class="fa-solid fa-arrow-left me-2"></i>Kembali ke Beranda
        </a>

        {{-- Informasi paket dan ringkasan harga langganan. --}}
        <header
            class="card mb-4 border-0 shadow-sm"
            style="background: linear-gradient(135deg, #ffffff 0%, {{ $subscriptionPackage->color }} 200%);"
        >
            <div class="card-body p-4 p-md-5">
                <div class="row align-items-center g-4">
                    <div class="col-12 col-lg-8">
                        <span class="badge bg-primary-lt mb-2">Paket Langganan</span>
                        <h1 class="mb-2">{{ $subscriptionPackage->name }}</h1>
                        <p class="text-secondary mb-0">{{ $subscriptionPackage->description }}</p>
                    </div>
                    <div class="col-12 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <span class="badge bg-blue-lt mb-3">
                                    {{ $books->total() }} buku
                                </span>
                                <div class="mb-3">
                                    <strong class="fs-2 text-warning">
                                        Rp {{ number_format($subscriptionPackage->prices, 0, ',', '.') }}
                                    </strong>
                                    <span class="text-secondary">/30 hari</span>
                                </div>
                                <a
                                    href="{{ route('subscription-packages.checkout', $subscriptionPackage) }}"
                                    class="btn btn-primary w-100"
                                >
                                    <i class="fa-solid fa-cart-shopping me-2"></i>Beli Paket Langganan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Judul dan keterangan daftar buku yang termasuk dalam paket. --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-3">
            <div>
                <h2 class="mb-1">Buku dalam Paket</h2>
                <p class="text-secondary mb-0">Daftar buku yang dipilih admin untuk paket ini.</p>
            </div>
        </div>

        {{-- Daftar buku paket beserta kategori, penulis, dan harga buku. --}}
        <div class="row g-4">
            @forelse ($books as $book)
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="card h-100 shadow-sm">
                        <div class="row row-0 flex-fill">
                            <div
                                class="col-4"
                                style="min-height: 190px; background-color: #f1f3f5; border-radius: 8px 0 0 8px; overflow: hidden;"
                            >
                                <img
                                    src="{{ $book->cover_url }}"
                                    class="w-100 h-100 object-cover"
                                    alt="Sampul {{ $book->title }}"
                                >
                            </div>
                            <div class="col">
                                <div class="card-body d-flex flex-column h-100">
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge bg-blue-lt">
                                            {{ $book->category?->name ?? 'Tanpa kategori' }}
                                        </span>
                                        <span class="badge bg-purple-lt">Buku Paket</span>
                                    </div>
                                    <h3 class="h4 mb-1">{{ $book->title }}</h3>
                                    <p class="text-secondary mb-2">{{ $book->writer }}</p>
                                    <p class="mb-3">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($book->description), 120) }}
                                    </p>
                                    <strong class="mt-auto {{ $book->price == 0 ? 'text-success' : 'text-primary' }}">
                                        {{ $book->price == 0 ? 'Gratis' : 'Rp ' . number_format($book->price, 0, ',', '.') }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="card">
                        <div class="card-body py-5 text-center text-secondary">
                            Admin belum menambahkan buku ke paket ini.
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Navigasi halaman jika daftar buku memiliki lebih dari satu halaman. --}}
        @if ($books->hasPages())
            <div class="mt-4">
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection
