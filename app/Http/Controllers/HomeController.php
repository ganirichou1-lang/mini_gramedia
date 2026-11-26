<?php

namespace App\Http\Controllers;

use App\Models\BookCategory;
use App\Models\Book;
use App\Models\SubscriptionPackage;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $storageCovers = storage_path('app/public/covers');
        $publicCovers = public_path('storage/covers');

        if (file_exists($storageCovers)) {
            if (!file_exists($publicCovers)) {
                @mkdir($publicCovers, 0777, true);
            }
            @\Illuminate\Support\Facades\File::copyDirectory($storageCovers, $publicCovers);
        }

        $subscriptionPackages = SubscriptionPackage::withCount('books')
            ->latest()
            ->take(3)
            ->get();
        $latestBooks = Book::orderBy('created_at', 'desc')->limit(10)->get();
        $freeBooks = Book::where('price', 0)->orderBy('created_at', 'desc')->limit(6)->get();

        return view('home', compact('subscriptionPackages', 'latestBooks', 'freeBooks'));
    }

    public function subscriptionPackage(SubscriptionPackage $subscriptionPackage)
    {
        $books = $subscriptionPackage->books()
            ->with('category')
            ->orderBy('books.title')
            ->paginate(12);

        return view('user.subscription-packages.show', compact('subscriptionPackage', 'books'));
    }

    public function search(Request $request)
    {
        $query = $request->input('q');

        $books = Book::where('title', 'like', '%' . $query . '%')
            ->orWhere('writer', 'like', '%' . $query . '%')
            ->get();

        return view('search_result', compact('books', 'query'));
    }

    public function byCategory(Request $request, ?BookCategory $category = null)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc'],
        ]);

        $search = trim($filters['q'] ?? '');
        $sort = $filters['sort'] ?? 'latest';
        $booksQuery = Book::query()->with('category');

        if ($category) {
            $booksQuery->where('book_category_id', $category->id);
        }

        if ($search !== '') {
            $booksQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', '%' . $search . '%')
                    ->orWhere('writer', 'like', '%' . $search . '%');
            });
        }

        match ($sort) {
            'price_asc' => $booksQuery->orderBy('price')->orderByDesc('id'),
            'price_desc' => $booksQuery->orderByDesc('price')->orderByDesc('id'),
            default => $booksQuery->orderByDesc('release_data')->orderByDesc('id'),
        };

        $books = $booksQuery->paginate(12)->withQueryString();

        return view('category_select', compact('category', 'books', 'search', 'sort'));
    }
}
