@extends('layout.app')

@section('content')
    <div class="container py-4">
        {{-- Navigasi breadcrumb untuk kembali ke beranda atau detail paket. --}}
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}">Home</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('subscription-packages.show', $subscriptionPackage) }}">
                        {{ $subscriptionPackage->name }}
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Pembayaran</li>
            </ol>
        </nav>

        {{-- Judul halaman dan tombol kembali ke detail paket. --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="fw-bold text-dark m-0">Pembayaran Paket Langganan</h2>
            <a
                href="{{ route('subscription-packages.show', $subscriptionPackage) }}"
                class="btn btn-outline-secondary btn-sm"
            >
                <i class="fa-solid fa-arrow-left me-1"></i>Kembali
            </a>
        </div>

        {{-- Area checkout: informasi pembayaran dan ringkasan pesanan. --}}
        <div class="row justify-content-center mt-3">
            {{-- Kartu informasi paket dan kode QR pembayaran. --}}
            <div class="col-md-6 col-lg-5 mb-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h3 class="text-center fw-bold text-uppercase text-dark mb-1">
                            {{ $subscriptionPackage->name }}
                        </h3>
                        <p class="text-center fs-2 fw-bold text-primary mb-3">
                            Rp {{ number_format($subscriptionPackage->prices, 0, ',', '.') }}
                        </p>
                        <p class="text-center text-secondary small mb-4">
                            Gunakan aplikasi e-wallet atau m-banking Anda untuk memindai QR di bawah ini.
                        </p>

                        {{-- QR saat ini berisi ID paket langganan. --}}
                        <div class="d-flex justify-content-center p-3 bg-light rounded-3 mb-3">
                            {!! QrCode::size(240)->generate($subscriptionPackage->id) !!}
                        </div>

                        {{-- Status pembayaran saat ini. --}}
                        <div class="text-center mt-3">
                            <span class="badge bg-success-lt text-success px-3 py-2">
                                <i class="fa-solid fa-clock me-1"></i>Menunggu Pembayaran
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu ringkasan harga paket langganan. --}}
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="checkout-card shadow-sm p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        {{-- Jumlah paket yang dibeli. --}}
                        <div class="mb-3">
                            <span class="fw-bold text-dark d-block mb-1">Ringkasan Pesanan</span>
                            <div class="d-flex justify-content-between text-secondary">
                                <span>Total item</span>
                                <span>1</span>
                            </div>
                        </div>

                        {{-- Harga paket yang dipilih. --}}
                        <div class="mb-3">
                            <span class="fw-bold text-dark d-block mb-1">Total harga</span>
                            <div class="d-flex justify-content-between text-secondary">
                                <span>{{ $subscriptionPackage->name }}</span>
                                <span>Rp {{ number_format($subscriptionPackage->prices, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        {{-- Diskon pesanan, saat ini masih nol. --}}
                        <div class="mb-3">
                            <span class="fw-bold text-dark d-block mb-1">Total diskon</span>
                            <div class="d-flex justify-content-between text-secondary">
                                <span>Diskon</span>
                                <span>Rp 0</span>
                            </div>
                        </div>

                        {{-- Total akhir yang harus dibayar. --}}
                        <div class="border-top pt-3 mb-4">
                            <div class="d-flex justify-content-between fw-bold text-dark">
                                <span>Total bayar</span>
                                <span>Rp {{ number_format($subscriptionPackage->prices, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('subscription-packages.purchase', $subscriptionPackage) }}" method="POST" class="mt-4">
                        @csrf
                        <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">
                            Bayar Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection