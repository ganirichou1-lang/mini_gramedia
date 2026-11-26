@extends('layout.app')

@section('content')
    {{-- Kontainer utama halaman daftar buku. --}}
    <div class="container mt-3">
        {{-- Notifikasi berhasil setelah proses data buku. --}}
        @if (session('success'))
            <div class="alert alert-success my-3">{{ session('success') }}</div>
        @endif

        {{-- Judul halaman dan tombol aksi. --}}
        <div class="d-flex justify-content-between align-items-center">
            <h3>Data Buku</h3>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.exports.books') }}" class="btn btn-outline-success">Ekspor Excel</a>
                <a href="{{ route('admin.books.create') }}" class="btn btn-success">Tambah Data Buku</a>
            </div>
        </div>

        {{-- Tabel buku yang datanya diisi melalui DataTables. --}}
        <table class="table table-bordered mt-3" id="data-buku">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Sampul Buku</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    {{-- Modal untuk menampilkan detail buku yang dipilih. --}}
    <div class="modal modal-blur fade" id="modal-detail" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                {{-- Judul modal dan tombol tutup. --}}
                <div class="modal-header">
                    <h5 class="modal-title">Detail Buku</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                {{-- Informasi buku yang diisi oleh JavaScript. --}}
                <div class="modal-body">
                    <div class="row">
                        <div class="col-4">
                            <img src="" id="data-cover" class="w-100 h-100 object-cover rounded" alt="Cover Buku">
                        </div>
                        <div class="col-4">
                            <div style="height: 50px">
                                <h3 class="text-primary" id="data-title"></h3>
                                <p class="badge badge-primary" id="data-category"></p>
                            </div>
                            <div>
                                <p>
                                    Harga <br>
                                    <span class="text-success">Rp </span>
                                    <span id="data-price" class="text-success"></span>
                                </p>
                                <p>Penerbit <br> <span id="data-publisher"></span></p>
                                <p>Tanggal Rilis <br> <span id="data-release-date"></span></p>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="height: 50px"></div>
                            <div>
                                <p>Penulis <br> <span id="data-writer"></span></p>
                                <p>Bahasa <br> <span id="data-language"></span></p>
                                <p>Jumlah Halaman <br> <span id="data-page-of-book"></span> halaman</p>
                            </div>
                        </div>

                        <div class="col-12 mt-3">
                            <hr>
                            <small class="fw-bold text-secondary text-uppercase mb-2 d-block">Deskripsi Buku</small>
                            <div id="data-description"
                                class="p-3 border rounded-3 bg-light text-dark overflow-y-auto overflow-x-hidden"
                                style="max-height: 180px; font-size: 0.95rem; line-height: 1.6; word-wrap: break-word;"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tombol penutup modal. --}}
            <div class="modal-footer">
                <button type="button" class="btn me-auto" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('scripts')
    {{-- Inisialisasi tabel dan pengisian modal detail buku. --}}
    <script>
        $(document).ready(function() {
            // Ambil dan tampilkan data buku melalui server-side DataTables.
            $("#data-buku").DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.books.index') }}",
                columns: [
                    // Nomor urut data.
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },

                    // Sampul buku.
                    {
                        data: 'coverImg',
                        name: 'coverImg',
                        orderable: true,
                        searchable: false
                    },

                    // Judul buku.
                    {
                        data: 'title',
                        name: 'title',
                    },

                    // Kategori buku.
                    {
                        data: 'book_category_id',
                        name: 'category.name'
                    },

                    // Harga buku.
                    {
                        data: 'price',
                        name: 'price'
                    },

                    // Tombol aksi buku.
                    {
                        data: 'action',
                        name: 'action',
                        searchable: false,
                        orderable: false
                    },
                ]
            });

            // Isi lalu tampilkan modal ketika tombol detail buku diklik.
            $("#data-buku").on('click', '.btn-detail', function() {
                const btn = $(this);

                // Ambil informasi buku dari atribut tombol detail.
                let title = btn.data('title');
                let category = btn.data('category');
                let price = btn.data('price');
                let publisher = btn.data('publisher');
                let writer = btn.data('writer');
                let language = btn.data('language');
                let pageOfBook = btn.data('pageOfBook');
                let releaseDate = btn.data('releaseDate');
                let description = btn.data('description');

                // Tampilkan informasi buku pada elemen modal.
                $("#data-title").text(title);
                $("#data-category").text(category);
                $("#data-price").text(price);
                $("#data-publisher").text(publisher);
                $("#data-writer").text(writer);
                $("#data-language").text(language);
                $("#data-page-of-book").text(pageOfBook);
                $("#data-release-date").text(releaseDate);

                $("#data-description").html(description);

                // Tampilkan sampul dan buka modal detail.
                let cover = btn.data('cover');
                $('#data-cover').attr('src', cover);

                $("#modal-detail").modal('show');
            });
        })
    </script>
@endpush
