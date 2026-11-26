<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\Checkout;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_detail_shows_purchase_options_and_book_information(): void
    {
        $book = $this->createBook();
        $package = SubscriptionPackage::create([
            'name' => 'Fiksi',
            'description' => 'Paket buku fiksi',
            'color' => '#000000',
            'prices' => 50000,
        ]);
        $book->subscriptionPackageBooks()->create([
            'subscription_package_id' => $package->id,
            'expired_date' => now()->addMonth()->toDateString(),
        ]);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Opsi Pembelian')
            ->assertSee('Satuan')
            ->assertSee('Fiksi')
            ->assertSee('Baca Selengkapnya')
            ->assertSee('Informasi Buku')
            ->assertDontSee('Tambah ke Keranjang')
            ->assertSee('fa-cart-arrow-down')
            ->assertSee('aria-disabled="true"', false);
    }

    public function test_cart_routes_are_disabled(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/cart')->assertNotFound();
        $this->actingAs($user)->post('/cart/items')->assertNotFound();
        $this->actingAs($user)->post('/cart/checkout')->assertNotFound();
    }

    public function test_free_book_purchase_is_completed_immediately(): void
    {
        $user = User::factory()->create();
        $book = $this->createBook(['price' => 0]);

        $this->actingAs($user)
            ->post(route('books.purchase', $book), ['purchase_option' => 'single'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Buku gratis berhasil ditambahkan ke koleksi Anda.');

        $this->assertDatabaseHas('checkouts', [
            'user_id' => $user->id,
            'payment_method' => 'Free',
            'total_price' => 0,
            'status' => 'Done',
        ]);
    }

    public function test_guest_cannot_create_a_book_transaction(): void
    {
        $book = $this->createBook();

        $this->post(route('books.purchase', $book), ['purchase_option' => 'single'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('checkouts', 0);
    }

    /**
     * Membuat kategori dan buku valid untuk pengujian transaksi.
     */
    private function createBook(array $attributes = []): Book
    {
        $category = BookCategory::create([
            'name' => 'Fiksi',
            'slug' => 'fiksi',
        ]);

        return Book::create(array_merge([
            'cover' => 'covers/book.jpg',
            'title' => 'Buku Contoh',
            'price' => 25000,
            'description' => 'Deskripsi buku contoh untuk pengujian.',
            'languange' => 'Indonesia',
            'publisher' => 'Penerbit Contoh',
            'writer' => 'Penulis Contoh',
            'release_data' => '2024-01-01',
            'page_of_book' => 120,
            'book_category_id' => $category->id,
        ], $attributes));
    }
}
