<?php

use App\Http\Controllers\BookCategoryController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\BookTransactionController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SubscriptionPackageBookController;
use App\Http\Controllers\SubscriptionPackageController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Sampul buku saat disk "public" memakai driver database (Vercel): disajikan lewat Laravel,
// menggantikan symlink public/storage. Di lokal, symlink biasa tetap dipakai.
if (config('filesystems.disks.public.driver') === 'database') {
    Route::get('/berkas/{path}', function (string $path) {
        abort_unless(str_starts_with($path, 'covers/') && \Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);

        return \Illuminate\Support\Facades\Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    })->where('path', '.*')->name('berkas.show');
}

// Halaman publik yang dapat diakses tanpa login.
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [HomeController::class, 'search'])->name('search');
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
Route::get('/subscription-packages/{subscriptionPackage}', [HomeController::class, 'subscriptionPackage'])
    ->name('subscription-packages.show');
Route::get('/category/{category:slug}', [HomeController::class, 'byCategory'])
    ->name('books.category');

Route::post('payments/midtrans-notification', [CheckoutController::class, 'receive']);

// Halaman dan tindakan yang hanya dapat diakses setelah login.
Route::middleware(['isLoggedIn'])->group(function () {
    Route::get('/logout', [UserController::class, 'logout'])->name('logout');
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');

    // Transaksi buku langsung untuk pengguna yang sudah login.
    Route::post('/books/{book}/purchase', [BookTransactionController::class, 'purchase'])
        ->name('books.purchase');

    // Keranjang belanja.
    Route::get('/cart', [CartController::class, 'index'])->name('carts');
    Route::post('/carts', [CartController::class, 'store'])->name('carts.store');
    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('carts.destroy');

   // checkout
    Route::post('/checkouts', [CheckoutController::class, 'store'])->name('checkouts.store');
    Route::get('/checkouts/{id}', [CheckoutController::class, 'show'])->name('checkouts.show');
    Route::get('/checkouts/(id)/sturck', [CheckoutController::class, 'success'])->name('checkouts.struk');

    // Halaman checkout paket langganan.
    Route::get('subscription-packages/{subscriptionPackage}/checkout', [SubscriptionPackageController::class, 'checkoutpage'])
        ->name('subscription-packages.checkout');
    Route::post('subscription-packages/{subscriptionPackage}/purchase', [SubscriptionPackageController::class, 'purchase'])
        ->name('subscription-packages.purchase');

    // Halaman administrasi hanya dapat diakses oleh admin yang sudah login.
    Route::prefix('admin')->name('admin.')->middleware(['isAdmin'])->group(function () {
        Route::get('/dashboard', function () {
            return view('admin.dashboard');
        })->name('dashboard');

        Route::get('exports/books', [BookController::class, 'export'])->name('exports.books');
        Route::get('exports/subscription-packages', [SubscriptionPackageController::class, 'export'])
            ->name('exports.subscription-packages');
        Route::get('exports/book-categories', [BookCategoryController::class, 'export'])
            ->name('exports.book-categories');
        // CRUD kategori buku tanpa halaman detail.
        Route::resource('book-categories', BookCategoryController::class)
            ->except('show');

        // Menampilkan daftar buku dan menyimpan pilihan buku ke paket.
        Route::get('subscription-packages/{id}/book', [SubscriptionPackageBookController::class, 'show'])
            ->name('subscription-packages.books');
        Route::post('subscription-packages/{id}/book', [SubscriptionPackageBookController::class, 'store'])
            ->name('subscription-packages.books.store');

        // CRUD paket langganan tanpa halaman detail admin.
        Route::resource('subscription-packages', SubscriptionPackageController::class)
            ->except('show');

        // CRUD buku tanpa halaman detail admin.
        Route::resource('books', BookController::class)
            ->except('show');
    });
});

// Form autentikasi hanya tersedia untuk pengguna yang belum login.
Route::middleware(['isGuest'])->group(function () {
    Route::get('/register', function () {
        return view('register');
    })->name('register');

    Route::get('/login', function () {
        return view('login');
    })->name('login');

    // Membatasi percobaan pendaftaran untuk mencegah spam.
    Route::post('/register', [UserController::class, 'register'])
        ->name('register.store')
        ->middleware('throttle:5,1');

    // Membatasi percobaan login.
    Route::post('/login', [UserController::class, 'login'])
        ->name('login.store')
        ->middleware('throttle:5,1');
});
