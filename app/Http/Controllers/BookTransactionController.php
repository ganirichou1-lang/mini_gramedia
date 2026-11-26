<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Checkout;
use App\Models\SubscriptionPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookTransactionController extends Controller
{
    /**
     * Membeli satu buku langsung menggunakan opsi yang dipilih.
     */
    public function purchase(Request $request, Book $book): RedirectResponse
    {
        $book->load('subscriptionPackageBooks.subscriptionPackage');
        $option = $this->validatedOption($request, $book);
        $package = $this->packageForBook($book, $option);
        $price = $package?->prices ?? $book->price;

        $this->createCheckout($request, [[
            'book' => $book,
            'package' => $package,
            'quantity' => 1,
            'unit_price' => $price,
        ]]);

        return redirect()->route('home')->with(
            'success',
            $price === 0
                ? 'Buku gratis berhasil ditambahkan ke koleksi Anda.'
                : 'Transaksi berhasil dibuat dan menunggu pembayaran.'
        );
    }

    /**
     * Memastikan opsi pilihan memang tersedia untuk buku tersebut.
     */
    private function validatedOption(Request $request, Book $book): string
    {
        $options = $book->subscriptionPackageBooks
            ->map(fn ($item) => 'package-'.$item->subscription_package_id)
            ->prepend('single')
            ->all();

        return $request->validate([
            'purchase_option' => ['required', 'string', Rule::in($options)],
        ])['purchase_option'];
    }

    /**
     * Mencari paket yang menyediakan buku sesuai opsi yang dipilih.
     */
    private function packageForBook(Book $book, string $option): ?SubscriptionPackage
    {
        if ($option === 'single' || ! preg_match('/^package-(\d+)$/', $option, $matches)) {
            return null;
        }

        return $book->subscriptionPackageBooks
            ->firstWhere('subscription_package_id', (int) $matches[1])
            ?->subscriptionPackage;
    }

    /**
     * Menyimpan transaksi dan rincian buku secara atomik.
     *
     * @param  array<int, array{book: Book, package: ?SubscriptionPackage, quantity: int, unit_price: int}>  $items
     */
    private function createCheckout(Request $request, array $items): Checkout
    {
        $items = collect($items);
        $totalPrice = $items->sum(fn (array $item) => $item['unit_price'] * $item['quantity']);

        return DB::transaction(function () use ($request, $items, $totalPrice): Checkout {
            $checkout = $request->user()->checkouts()->create([
                'payment_method' => $totalPrice === 0 ? 'Free' : 'Virtual Account',
                'total_book' => $items->sum('quantity'),
                'total_book_price' => $totalPrice,
                'total_price' => $totalPrice,
                'status' => $totalPrice === 0 ? 'Done' : 'Pending',
            ]);

            foreach ($items as $item) {
                $checkout->checkoutBooks()->create([
                    'book_id' => $item['book']->id,
                    'subscription_package_id' => $item['package']?->id,
                    'total_book' => $item['quantity'],
                ]);
            }

            return $checkout;
        });
    }
}
