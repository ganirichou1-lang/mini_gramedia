@extends('layout.app')

@push('style')
    <style>
        /* Gaya halaman detail buku dan panel transaksi yang selalu terlihat. */
        .book-cover-panel {
            min-height: 350px;
            background: #f8f9fa;
        }

        .book-cover-panel img {
            max-height: 350px;
            object-fit: contain;
        }

        .purchase-option {
            min-height: 88px;
            cursor: pointer;
        }

        .description-clamped {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .style-width-label {
            min-width: 110px;
            display: inline-block;
        }

        .fixed-bottom-actions {
            z-index: 1020;
        }

        body {
            padding-bottom: 88px;
        }
    </style>
@endpush

@section('content')
    <form id="book-purchase-form" method="POST" action="{{ route('carts.store') }}">
        @csrf
        <div class="page-body">
            <div class="container-xl py-5">
                {{-- Bagian utama: sampul di kiri dan informasi pembelian di kanan. --}}
                <div class="row g-4">
                    <div class="col-lg-5 col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div
                                class="card-body book-cover-panel rounded-3 d-flex align-items-center justify-content-center p-4">
                                <img src="{{ $book->cover_url }}" alt="Sampul buku {{ $book->title }}"
                                    class="img-fluid rounded shadow-sm">
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7 col-md-6">
                        {{-- Judul dan opsi pembelian buku. --}}
                        <h1 class="h2 fw-bold text-dark mb-0">{{ $book->title }}</h1>
                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted small text-uppercase mb-2">Opsi Pembelian</label>
                            <div class="row g-2">
                                @forelse ($book->subscriptionPackageBooks as $packageBook)
                                    @if ($packageBook->subscriptionPackage)
                                        <div class="col-sm-6">
                                            <label class="form-selectgroup-item w-100">
                                                <input type="radio" name="purchase_option"
                                                    value="{{ $packageBook->subscriptionPackage->id }}"
                                                    class="form-selectgroup-input" form="book-purchase-form">
                                                <span
                                                    class="form-selectgroup-label purchase-option d-flex flex-column align-items-start justify-content-center text-start p-3 border rounded-3">
                                                    <span
                                                        class="text-muted small">{{ $packageBook->subscriptionPackage->name }}</span>
                                                    <span class="h3 fw-bold text-dark mb-0">
                                                        Rp{{ number_format($packageBook->subscriptionPackage->prices, 0, ',', '.') }}
                                                    </span>
                                                </span>
                                            </label>
                                        </div>
                                    @endif
                                @empty
                                @endforelse
                                <div class="col-sm-6">
                                    <label class="form-selectgroup-item w-100">
                                        <input type="radio" name="purchase_option" value="none"
                                            class="form-selectgroup-input" form="book-purchase-form" checked>
                                        <span
                                            class="form-selectgroup-label purchase-option d-flex flex-column align-items-start justify-content-center text-start p-3 border rounded-3">
                                            <span class="text-muted small">Satuan</span>
                                            <span class="h3 fw-bold text-dark mb-0">
                                                {{ $book->price === 0 ? 'Gratis' : 'Rp' . number_format($book->price, 0, ',', '.') }}
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Informasi akses digital seperti pada rancangan. --}}
                        <div class="card bg-light border-0 rounded-3 mb-4">
                            <div class="card-body p-3">
                                <h2 class="h4 fw-bold mb-1">Konten ini dapat dibaca melalui aplikasi Gramedia Digital</h2>
                                <p class="text-muted small mb-2">
                                    Download aplikasi Gramedia Digital yang tersedia di seluruh perangkat iOS dan Android.
                                </p>
                                <div class="d-flex gap-2">
                                    <a href="#" class="btn btn-dark btn-sm">Google Play</a>
                                    <a href="#" class="btn btn-dark btn-sm">App Store</a>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Deskripsi dibatasi tiga baris dengan kontrol baca selengkapnya. --}}
                        <section class="mb-4">
                            <h2 class="h3 fw-bold mb-2">Deskripsi</h2>
                            <div class="text-muted small lh-base description-clamped" id="bookDescription">
                                {!! nl2br(e(strip_tags($book->description))) !!}
                            </div>
                            <button type="button" class="btn btn-link btn-sm p-0 mt-2 text-decoration-none"
                                id="toggleDescription" aria-expanded="false">
                                Baca Selengkapnya
                            </button>
                        </section>

                        {{-- Metadata buku disusun mengikuti contoh tampilan. --}}
                        <section>
                            <h2 class="h3 fw-bold mb-3">Informasi Buku</h2>
                            <div class="row g-2 text-muted small">
                                <div class="col-md-6">
                                    <div class="d-flex mb-2"><span class="style-width-label">Bahasa</span><strong
                                            class="text-dark">: {{ $book->languange }}</strong></div>
                                    <div class="d-flex mb-2"><span class="style-width-label">Penerbit</span><strong
                                            class="text-dark">: {{ $book->publisher }}</strong></div>
                                    <div class="d-flex mb-2"><span class="style-width-label">Penulis</span><strong
                                            class="text-dark">: {{ $book->writer }}</strong></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex mb-2"><span class="style-width-label">Tanggal Rilis</span><strong
                                            class="text-dark">:
                                            {{ \Illuminate\Support\Carbon::parse($book->release_data)->translatedFormat('d F Y') }}</strong>
                                    </div>
                                    <div class="d-flex mb-2"><span class="style-width-label">Halaman</span><strong
                                            class="text-dark">: {{ $book->page_of_book }} Halaman</strong></div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bilah aksi tetap di bawah agar transaksi selalu mudah dijangkau. --}}
        <div class="fixed-bottom fixed-bottom-actions bg-white border-top shadow-lg py-2">
            <div class="container-xl">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                        <img src="{{ $book->cover_url }}" alt="" class="rounded border"
                            style="width: 44px; height: 52px; object-fit: cover;">
                        <div class="overflow-hidden">
                            <h2 class="h4 mb-0 text-truncate">{{ $book->title }}</h2>
                            <span class="fw-bold text-dark small">
                                {{ $book->price === 0 ? 'Gratis' : 'Rp' . number_format($book->price, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <input type="hidden" name="book_id" value="{{ $book->id }}">
                    <div class="d-flex gap-2">
                        <button type="submit" name="action" value="add_to_cart" class="btn btn-outline-primary">
                            Masukkan ke Keranjang
                        </button>
                        <button type="submit" name="purchase_action" value="buy_now" class="btn btn-primary">
                            Beli Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Mengatur aksi deskripsi tanpa memuat pustaka tambahan.
        document.getElementById('toggleDescription').addEventListener('click', function() {
            const description = document.getElementById('bookDescription');
            const expanded = this.getAttribute('aria-expanded') === 'true';

            description.classList.toggle('description-clamped', expanded);
            this.setAttribute('aria-expanded', String(!expanded));
            this.textContent = expanded ? 'Baca Selengkapnya' : 'Tutup';
        });
    </script>
@endpush
