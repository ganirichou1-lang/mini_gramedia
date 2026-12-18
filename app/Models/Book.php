<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// nama nama field yang akan diisi oleh pengguna/sistem, bukan default dari database
// id dan timestamps: diisi default oleh sistem database
#[Fillable(['cover', 'title', 'price', 'description', 'languange', 'publisher', 'writer', 'release_data', 'page_of_book', 'book_category_id'])]

class Book extends Model
{
    protected $fillable = [
        'cover',
        'title',
        'price',
        'description',
        'languange',
        'publisher',
        'writer',
        'release_data',
        'page_of_book',
        'book_category_id'
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'book_category_id', 'id');
    }

    public function checkoutBook(): HasMany {
        return $this->hasMany(CheckoutBook::class);
    }

    public function subscriptionPackageBooks(): HasMany
    {
        return $this->hasMany(SubscriptionPackageBook::class);
    }

    public function subsctiptionPackageBook(): HasMany {
        return $this->hasMany(SubscriptionPackageBook::class);
    }

    public function getCoverUrlAttribute(): string
    {
        if (empty($this->cover)) {
            return '';
        }

        // Ambil nama file dan subfolder covers jika ada
        if (preg_match('~(covers/[^\s?#\'"]+)~i', $this->cover, $matches)) {
            return $this->storageUrl($matches[1]);
        }

        // Jika URL atau path mengandung kata 'storage/'
        if (preg_match('#storage/(.*)$#i', $this->cover, $matches)) {
            return $this->storageUrl($matches[1]);
        }

        // Jika URL eksternal valid
        if (filter_var($this->cover, FILTER_VALIDATE_URL)) {
            return $this->cover;
        }

        return $this->storageUrl(ltrim($this->cover, '/'));
    }

    /**
     * URL berkas di disk "public": lewat symlink /storage di lokal,
     * atau lewat route berkas.show saat berkas disimpan di database (Vercel).
     */
    private function storageUrl(string $path): string
    {
        return config('filesystems.disks.public.driver') === 'database'
            ? route('berkas.show', $path)
            : asset('storage/'.$path);
    }
}
