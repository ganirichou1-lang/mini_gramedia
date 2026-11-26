<?php

namespace App\Http\Controllers;

use App\Exports\SubscriptionPackagesExport;
use App\Models\SubscriptionPackage;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class SubscriptionPackageController extends Controller
{
    public function export(): BinaryFileResponse
    {
        return Excel::download(new SubscriptionPackagesExport, 'paket-langganan.xlsx');
    }

    /**
     * Menampilkan daftar paket langganan untuk halaman admin.
     */
    public function index(Request $request)
    {
        // DataTables meminta data dalam format JSON melalui request AJAX.
        if ($request->ajax()) {
            return DataTables::eloquent(SubscriptionPackage::query())
                ->addIndexColumn()
                ->addColumn('action', function ($data) {
                    // Siapkan URL dan token keamanan untuk tombol aksi paket.
                    $deleteUrl = route('admin.subscription-packages.destroy', $data->id);
                    $booksUrl = route('admin.subscription-packages.books', $data->id);
                    $csrfToken = csrf_field();
                    $httpMethod = method_field('DELETE');

                    // Form hapus meminta konfirmasi sebelum mengirim permintaan DELETE.
                    $deleteButton = '
                        <form action="' . $deleteUrl . '" method="POST" class="d-inline">
                            ' . $csrfToken . $httpMethod . '
                            <button
                                type="submit"
                                class="btn btn-sm btn-danger"
                                onclick="return confirm(\'Apakah anda yakin ingin menghapus paket langganan ini?\')"
                            >
                                Hapus
                            </button>
                        </form>
                    ';

                    // Tombol Buku membuka pengelolaan isi paket yang dipilih.
                    $booksButton = '<a href="' . $booksUrl . '" class="btn btn-sm btn-primary me-2">Buku</a>';

                    return $deleteButton . $booksButton;
                })
                // Kolom action berisi HTML tombol, bukan teks biasa.
                ->rawColumns(['action'])
                ->toJson();
        }

        // Tampilkan halaman admin jika request bukan AJAX.
        return view('admin.subscription-packages.index');
    }

    /**
     * Menampilkan formulir untuk membuat paket langganan.
     */
    public function create()
    {
        return view('admin.subscription-packages.create');
    }

    /**
     * Memvalidasi dan menyimpan paket langganan baru.
     */
    public function store(Request $request)
    {
        // Validasi data paket sebelum disimpan.
        $validateData = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:20'],
            'prices' => ['required', 'numeric'],
        ]);

        // Buat paket baru dari data yang sudah tervalidasi.
        SubscriptionPackage::create($validateData);

        // Kembali ke daftar paket dengan pesan berhasil.
        return redirect()
            ->route('admin.subscription-packages.index')
            ->with('success', 'Pilihan paket langganan berhasil ditambahkan!');
    }

    /**
     * Halaman detail admin belum digunakan.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Menampilkan formulir untuk mengubah paket langganan.
     */
    public function edit(string $id)
    {
        // Ambil paket yang akan diedit; hentikan dengan 404 jika tidak ditemukan.
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);

        return view('admin.subscription-packages.edit', compact('subscriptionPackage'));
    }

    /**
     * Memvalidasi dan memperbarui data paket langganan.
     */
    public function update(Request $request, string $id)
    {
        // Pastikan paket tujuan tersedia sebelum memperbarui datanya.
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);

        // Validasi perubahan data paket.
        $validateData = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:20'],
            'prices' => ['required', 'numeric'],
        ]);

        // Simpan perubahan yang sudah tervalidasi.
        $subscriptionPackage->update($validateData);

        // Kembali ke daftar paket dengan pesan berhasil.
        return redirect()
            ->route('admin.subscription-packages.index')
            ->with('success', 'Paket langganan berhasil diperbarui!');
    }

    /**
     * Menghapus paket langganan yang dipilih.
     */
    public function destroy(string $id)
    {
        // Cari paket yang akan dihapus atau kembalikan 404 jika tidak ditemukan.
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);

        $subscriptionPackage->delete();

        // Kembali ke daftar paket setelah penghapusan.
        return redirect()
            ->route('admin.subscription-packages.index')
            ->with('success', 'Paket langganan berhasil dihapus!');
    }

    /**
     * Menampilkan halaman checkout untuk paket langganan yang dipilih.
     */
    public function checkoutpage(SubscriptionPackage $subscriptionPackage)
    {
        // Kirim detail paket terpilih ke halaman checkout.
        return view('user.subscription-packages.checkout', compact('subscriptionPackage'));
    }

    /**
     * Mencatat pembelian paket dan mengaktifkannya selama 30 hari.
     */
    public function purchase(Request $request, SubscriptionPackage $subscriptionPackage)
    {
        // Simpan langganan untuk pengguna yang sedang login dan aktifkan selama 30 hari.
        $request->user()->SubscriptionPackageUser()->create([
            'subscription_package_id' => $subscriptionPackage->id,
            'expired_date' => now()->addDays(30)->toDateString(),
        ]);

        // Arahkan pengguna ke beranda dengan notifikasi pembelian berhasil.
        return redirect()
            ->route('home')
            ->with('success', 'Paket langganan berhasil dibeli!');
    }
}
