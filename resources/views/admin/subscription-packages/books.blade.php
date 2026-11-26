@extends('layout.app')

@section('content')
    <div class="container mt-3">
        @if (session('success'))
            {{-- Menampilkan notifikasi setelah buku berhasil diproses. --}}
            <div class="alert alert-success my-3">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            {{-- Menampilkan pesan jika proses sebelumnya gagal. --}}
            <div class="alert alert-danger my-3">{{ session('error') }}</div>
        @endif

        <div class="justify-content-between">
            <h3>
                Data Buku yang akan Dipilih Untuk Paket Langganan
                <b>{{ $subscriptionPackage->name }}</b>
            </h3>

            <form
                action="{{ route('admin.subscription-packages.books.store', $subscriptionPackage->id) }}"
                id="addBookForm"
                method="POST"
            >
                {{-- Token CSRF melindungi pengiriman data form ke server. --}}
                @csrf

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Daftar Buku</span>

                        {{-- Tombol muncul ketika setidaknya ada satu buku yang dipilih. --}}
                        <button
                            type="submit"
                            id="btnSubmitBooks"
                            class="btn btn-primary d-none"
                        >
                            <i class="fas fa-plus me-1"></i>
                            Tambah ke paket langganan
                            (<span id="selectedCount">0</span>)
                        </button>
                    </div>

                    <div class="card-body">
                        {{-- Baris buku dimuat dari server oleh DataTables. --}}
                        <table
                            class="table table-bordered mt-3 w-100"
                            id="data-buku"
                        >
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>#</th>
                                    <th>Sampul Buku</th>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function () {
            // Memuat daftar buku secara bertahap dari server.
            const bookTable = $('#data-buku').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.subscription-packages.books', $subscriptionPackage->id) }}",
                columns: [
                    {
                        // Checkbox hanya ditampilkan untuk buku yang belum masuk paket.
                        data: 'id',
                        name: 'id',
                        searchable: false,
                        orderable: false,
                        render: function (id, type, book) {
                            // Mengosongkan kolom checkbox jika buku sudah masuk ke paket.
                            if (book.is_assigned_to_package) {
                                return '';
                            }

                            // Mengirim ID buku dalam bentuk array untuk proses penyimpanan.
                            return `<input
                                type="checkbox"
                                value="${id}"
                                name="book_ids[]"
                                class="book-checkbox"
                            >`;
                        }
                    },
                    {
                        // Menampilkan nomor urut yang ditambahkan oleh controller.
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        searchable: false,
                        orderable: false
                    },
                    {
                        // Menampilkan gambar sampul yang dibentuk oleh controller.
                        data: 'coverImg',
                        name: 'coverImg',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'title',
                        name: 'title'
                    },
                    {
                        // Memakai relasi kategori untuk pencarian dan pengurutan.
                        data: 'book_category_id',
                        name: 'category.name'
                    },
                    {
                        data: 'price',
                        name: 'price'
                    }
                ]
            });

            // Menghitung pilihan dan menampilkan atau menyembunyikan tombol tambah.
            function updateButtonVisibility() {
                const checkedCount = $('.book-checkbox:checked').length;
                $('#selectedCount').text(checkedCount);
                $('#btnSubmitBooks').toggleClass('d-none', checkedCount === 0);
            }

            // Memperbarui jumlah pilihan saat checkbox berubah.
            $('#data-buku tbody').on('change', '.book-checkbox', updateButtonVisibility);

            // Menghitung ulang pilihan setelah DataTables menggambar ulang tabel.
            bookTable.on('draw', updateButtonVisibility);
        });
    </script>
@endpush
