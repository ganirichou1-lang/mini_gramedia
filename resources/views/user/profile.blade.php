@extends('layout.app')

@section('content')
    <div class="container py-4">
        <header class="mb-4">
            <h1 class="mb-1">Profil Saya</h1>
            <p class="text-secondary mb-0">{{ $user->name }} &middot; {{ $user->email }}</p>
        </header>

        <section aria-labelledby="purchased-packages-heading">
            <h2 id="purchased-packages-heading" class="h3 mb-3">Paket Langganan Saya</h2>

            <div class="row g-4">
                @forelse ($purchasedPackages as $purchase)
                    @php
                        $isActive = \Illuminate\Support\Carbon::parse($purchase->expired_date)->greaterThanOrEqualTo(today());
                    @endphp

                    <div class="col-12 col-md-6 col-lg-4">
                        <article class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column">
                                @if ($purchase->SubscriptionPackage)
                                    <h3 class="h4 mb-2">{{ $purchase->SubscriptionPackage->name }}</h3>
                                    <p class="text-secondary">
                                        {{ $purchase->SubscriptionPackage->description }}
                                    </p>
                                @else
                                    <h3 class="h4 mb-2">Paket tidak tersedia</h3>
                                @endif

                                <div class="mb-3">
                                    <span class="badge {{ $isActive ? 'bg-success-lt text-success' : 'bg-secondary-lt text-secondary' }}">
                                        {{ $isActive ? 'Aktif' : 'Kedaluwarsa' }}
                                    </span>
                                </div>

                                <p class="text-secondary mt-auto mb-3">
                                    Berlaku sampai
                                    <strong>{{ \Illuminate\Support\Carbon::parse($purchase->expired_date)->format('d M Y') }}</strong>
                                </p>

                                @if ($purchase->SubscriptionPackage)
                                    <a
                                        href="{{ route('subscription-packages.show', $purchase->SubscriptionPackage) }}"
                                        class="btn btn-outline-primary"
                                    >
                                        Lihat Paket
                                    </a>
                                @endif
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body py-5 text-center">
                                <p class="text-secondary mb-3">Anda belum memiliki paket langganan.</p>
                                <a href="{{ route('home') }}" class="btn btn-primary">Jelajahi Paket</a>
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
