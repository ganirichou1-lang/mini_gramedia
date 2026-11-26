<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackageBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class SubscriptionPackageBookController extends Controller
{
    // Menampilkan halaman pemilihan buku dan data untuk tabel AJAX.
    public function show($subscriptionPackageId, Request $request)
    {
        // Memastikan paket langganan yang dipilih memang tersedia.
        $subscriptionPackage = SubscriptionPackage::findOrFail($subscriptionPackageId);

        if ($request->ajax()) {
            // Memuat kategori dan status apakah buku sudah ditambahkan ke paket mana pun.
            $model = Book::query()
                ->with('category')
                ->withExists('subsctiptionPackageBook as is_assigned_to_package');

            return DataTables::eloquent($model)
                // Memberi nomor urut pada setiap baris buku.
                ->addIndexColumn()
                // Menampilkan sampul buku sebagai gambar di tabel.
                ->addColumn('coverImg', function ($book) {
                    return '<img src="' . asset($book->cover) . '" width="100" class="d-block mx-auto" />';
                })
                // Memformat harga buku ke dalam format rupiah.
                ->editColumn('price', function ($book) {
                    return 'Rp ' . number_format($book->price, 0, ',', '.');
                })
                // Mengambil nama kategori melalui relasi buku.
                ->editColumn('book_category_id', function ($book) {
                    return e($book->category?->name ?? '-');
                })
                // Mengizinkan gambar sampul sebagai HTML dan mengirim data JSON.
                ->rawColumns(['coverImg'])
                ->toJson();
        }

        return view('admin.subscription-packages.books', compact('subscriptionPackage'));
    }

    // Menyimpan buku yang dipilih ke paket langganan.
    public function store(Request $request, $id)
    {
        // Memastikan paket tujuan tersedia sebelum menyimpan buku.
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);
        // Memastikan setidaknya satu buku dipilih dan semua ID buku valid serta unik.
        $validated = $request->validate([
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['required', 'integer', 'distinct', 'exists:books,id'],
        ]);
        // Mengisi tanggal kedaluwarsa secara otomatis dengan tanggal hari ini.
        $expiredDate = now()->toDateString();

        // Menyimpan semua perubahan dalam satu transaksi database.
        $addedCount = DB::transaction(function () use ($subscriptionPackage, $validated, $expiredDate) {
            // Mencari buku pilihan yang sudah terdaftar di paket mana pun.
            $existingBookIds = SubscriptionPackageBook::query()
                ->whereIn('book_id', $validated['book_ids'])
                ->pluck('book_id')
                ->all();
            // Menghindari penambahan ulang buku yang sudah terdaftar.
            $newBookIds = array_diff($validated['book_ids'], $existingBookIds);

            // Menautkan buku baru beserta tanggalnya ke paket tujuan.
            $subscriptionPackage->SubscriptionPackageBook()->createMany(
                array_map(
                    fn ($bookId) => [
                        'book_id' => $bookId,
                        'expired_date' => $expiredDate,
                    ],
                    $newBookIds
                )
            );

            return count($newBookIds);
        });

        // Menampilkan notifikasi berdasarkan hasil penyimpanan buku.
        $message = $addedCount > 0
            ? "{$addedCount} buku berhasil ditambahkan ke paket langganan."
            : 'Semua buku yang dipilih sudah ada di paket langganan.';

        return redirect()->back()->with('success', $message);
    }
}