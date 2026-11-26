@extends('layout.app')

    @section('content')
        <div class="container mp-4">
            <h2 class="fw-bold mb-4">Keranjang Belanja</h2>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">tutup</button>
                </div>
            @endif

            {{-- checkbox pilih semua --}}
            <div class="row g-4">

                {{-- bagian kiri --}}
                <div class="col-lg-8">
                    <div class="cart border rounded-3 p-3 mb-3 shadow-sm">
                        <div class="form-check d-flex align-items-center">
                            <label class="form-check-label fw-medium" for="check-all">
                                <span id="cart-count">{{ $carts->count() }}</span> Buku Terpilih
                            </label>
                        </div>

                        {{-- list yang di masukkan ke keranjang --}}
                        @forelse ($carts as $cart)
                            <div class="card border rounded-3 p-3 mb-5 shadow-sm position-relative">
                                <div class="d-flex align-items-center">
                                    {{-- checkbox item --}}
                                    <div class="form-check me-3">
                                        <input type="checkbox" class="form-check-input item-checkbox" name="selected_carts[]"
                                            value="{{ $cart->id }}" data-price="{{ $cart->display_price }}" checked>
                                    </div>

                                    {{-- gambar --}}
                                    <div class="flex-shrink-0 me-3">
                                        <img src="{{ $cart->book->cover ?? '' }}" alt="{{ $cart->book->title ?? 'Tanpa Buku' }}"
                                            class="rounded" style="width: 70px; height: 100px; object-fit: cover;">
                                    </div>

                                    <div class="flex-grow-1">
                                        <div class="text-muted small">
                                            {{ $cart->book->writer ?? 'Penulis Tidak di Ketahui' }}
                                        </div>
                                        <h4 class="fw-bold mb-0 text-dark">
                                            {{ $cart->book->title ?? 'Judul Buku ' }}
                                        </h4>
                                    </div>

                                    <div class="text-end d-flex flex-column align-items-end justify-content-between style-price-container"
                                        style="height: 100px;">
                                        <div>
                                            <h4 class="fw-bold mb-0">
                                                Rp {{ number_format($cart->display_price, 0, ',', '.') }}
                                            </h4>
                                            <div class="small">
                                            @if ($cart->subscriptionPackage)
                                                <span
                                                    class="badge bg-green text-green-fg">{{ $cart->subscriptionPackage->name }}
                                                </span>
                                            @else
                                                <span class="badge bg-azure text-azure-fg">Medium</span>
                                            @endif
                                            </div>
                                        </div>

                                        <form action="{{ route('carts.destroy', $cart->id) }}" method="POST"
                                            onsubmit="return confirm('Hapus item ini dari keranjang?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger" title="Hapus">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="card p-5 text-center text-muted border rounded-3">
                                <p class="mb-0">Keranjang belanja masih kosong</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- bagian kanan --}}
                <div class="col-lg-4">
                    <div class="card border rounded-4 p-4 shadow-sm position-sticky" style="top: 20px;">
                        <h5 class="fw-bold mb-4">
                            Ringkasan Keranjang
                        </h5>

                        <div class="d-flex justify-content-between mb-3 text-muted">
                            <span>
                                Total Belanja (<span id="total-selected-count">{{ $carts->count() }}</span> Buku)
                            </span>
                        </div>

                        <div class="mb-3">
                            @foreach ($carts as $cart)
                                <div
                                    class="summary-row d-flex justify-content-between small mb-1 {{ $cart->needs_package ? 'text-danger' : 'text-muted' }}"
                                    data-cart-id="{{ $cart->id }}">
                                    <span class="text-truncate pe-3">{{ $cart->book->title }}</span>
                                    <span class="fw-medium" style="text-align: right;">
                                        Rp{{ number_format($cart->display_price, 0, ',', '.') }}
                                        @if ($cart->needs_package)
                                            <br><small class="text-danger">Perlu membeli paket</small>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <hr class="my-3">

                        <div class="d-flex justify-content-between mb-3 text-muted">
                            <span>Total</span>
                            <span class="text-dark fw-medium" id="total-price-text">
                                Rp{{ number_format($totalPrice, 0, ',', '.') }}
                            </span>
                        </div>

                        <form method="post" action="{{ route('checkouts.store') }}" id="form-checkout">
                            @csrf
                            <div class="" id="checkout-inputs"></div>
                            <button type="submit" class="btn btn-primary w-100 py-2.6 rounded-pill fw-semibold"
                                id="btn-checkout" @disabled($carts->isEmpty())>Checkout</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const checkboxes = document.querySelectorAll('.item-checkbox');
                const totalPriceText = document.getElementById('total-price-text');
                const totalCountText = document.getElementById('total-selected-count');
                const cartCount = document.getElementById('cart-count');
                const btnCheckout = document.getElementById('btn-checkout');
                const checkoutInputs = document.getElementById('checkout-inputs');

                const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');

                function updateSummary() {
                    const checked = [...checkboxes].filter(cb => cb.checked);
                    const total = checked.reduce((sum, cb) => sum + Number(cb.dataset.price), 0);

                    totalPriceText.textContent = rupiah(total);
                    totalCountText.textContent = checked.length;
                    cartCount.textContent = `(${checked.length})`;

                    checkboxes.forEach(cb => {
                        const row = document.querySelector(`.summary-row[data-cart-id="${cb.value}"]`);
                        if (row) {
                            if (cb.checked) {
                                row.classList.remove('d-none');
                            } else {
                                row.classList.add('d-none');
                            }
                        }
                    });

                    btnCheckout.disabled = checked.length === 0;
                    checkoutInputs.innerHTML = '';
                    checked.forEach(cb => {
                        checkoutInputs.innerHTML +=
                            `<input type="hidden" name="selected_carts[]" value="${cb.value}">`;
                    });
                }

                checkboxes.forEach(cb => cb.addEventListener('change', updateSummary));
                updateSummary();
            });
        </script>
    @endsection