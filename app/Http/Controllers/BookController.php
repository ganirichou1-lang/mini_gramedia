<?php

namespace App\Http\Controllers;

use App\Exports\BooksExport;
use App\Models\Book;
use App\Models\BookCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class BookController extends Controller
{
    public function export(): BinaryFileResponse
    {
        return Excel::download(new BooksExport, 'buku.xlsx');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $model = Book::query()->with('category');

            return DataTables::eloquent($model)
                ->addIndexColumn()
                ->addColumn('coverImg', function ($row) {
                    return '<img src="'.$row->cover_url.'" width="80" class="d-block mx-auto rounded shadow-sm" />';
                })
                ->addColumn('price', function ($row) {
                    return 'Rp '.number_format($row->price, 0, ',', '.');
                })
                ->editColumn('book_category_id', function ($row) {
                    return $row->category?->name ?? '-';
                })
                ->addColumn('action', function ($row) {
                    $btnEdit = '<a href="'.route('admin.books.edit', $row->id).'" class="btn btn-primary me-2">Edit</a>';
                    $btnDelete = '<form method="POST" action="'.route('admin.books.destroy', $row->id).'" class="d-inline">'.csrf_field().method_field('DELETE').'<button type="submit" class="btn btn-danger" onclick="return confirm(\'Apakah anda yakin ingin menghapus buku ini?\')">Delete</button></form>';
                    $btnDetail = '<button type="button" class="btn btn-warning btn-detail ms-2"
                    data-cover="'.$row->cover_url.'"
                    data-title="'.e($row->title).'"
                    data-category="'.e($row->category?->name ?? '-').'"
                    data-price="'.$row->price.'"
                    data-writer="'.e($row->writer).'"
                    data-publisher="'.e($row->publisher).'"
                    data-language="'.e($row->languange).'"
                    data-page-of-book="'.$row->page_of_book.'"
                    data-release-date="'.date('d M Y', strtotime($row->release_data)).'"
                    data-description="'.e($row->description).'">Detail</button>';

                    return $btnEdit.$btnDelete.$btnDetail;
                })
                ->rawColumns(['action', 'coverImg'])
                ->toJson();
        }

        return view('admin.books.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $bookCategories = BookCategory::all();

        return view('admin.books.create', compact('bookCategories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->merge([
            'release_date' => $request->input('release_date', $request->input('release_data')),
        ]);

        $validatedData = $request->validate([
            'cover' => ['required', 'mimes:jpg,jpeg,png,svg,webp'],
            'title' => ['required'],
            'writer' => ['required'],
            'publisher' => ['required'],
            'price' => ['required', 'numeric'],
            'languange' => ['required'],
            'description' => ['nullable'],
            'book_category_id' => ['required', 'exists:book_categories,id'],
            'page_of_book' => ['required', 'numeric'],
            'release_date' => ['required', 'date'], // nama field di form
        ]);

        // map release_date (nama field di form) ke release_data (kolom di DB)
        $validatedData['release_data'] = $validatedData['release_date'];
        unset($validatedData['release_date']);

        if ($request->file('cover')) {
            $cover = $request->file('cover');
            $namaFile = time().'.'.$cover->getClientOriginalExtension();
            Storage::disk('public')->putFileAs('covers', $cover, $namaFile);
            $validatedData['cover'] = 'covers/'.$namaFile;

            if (!file_exists(public_path('storage/covers'))) {
                @mkdir(public_path('storage/covers'), 0777, true);
            }
            @copy(storage_path('app/public/covers/'.$namaFile), public_path('storage/covers/'.$namaFile));
        }

        Book::create($validatedData);

        return redirect()->route('admin.books.index')->with('success', 'Berhasil membuat data buku baru');
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        // Ambil buku beserta kategori dan paket langganan yang menyediakan buku ini.
        $book->load([
            'category',
            'subscriptionPackageBooks.subscriptionPackage',
        ]);

        return view('user.books.show', compact('book'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $book = Book::findOrFail($id);
        $bookCategories = BookCategory::all();

        return view('admin.books.edit', compact('book', 'bookCategories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $book = Book::findOrFail($id);

        $request->merge([
            'release_date' => $request->input('release_date', $request->input('release_data')),
        ]);

        $validatedData = $request->validate([
            'cover' => ['nullable', 'mimes:jpg,jpeg,png,svg,webp'],
            'title' => ['required'],
            'writer' => ['required'],
            'publisher' => ['required'],
            'price' => ['required', 'numeric'],
            'languange' => ['required'],
            'description' => ['nullable'],
            'book_category_id' => ['required', 'exists:book_categories,id'],
            'page_of_book' => ['required', 'numeric'],
            'release_date' => ['required', 'date'], // nama field di form
        ]);

        // map release_date (nama field di form) ke release_data (kolom di DB)
        $validatedData['release_data'] = $validatedData['release_date'];
        unset($validatedData['release_date']);

        if ($request->file('cover')) {
            if ($book->cover) {
                $oldCoverFile = basename($book->cover);
                Storage::disk('public')->delete('covers/'.$oldCoverFile);
                if (file_exists(public_path('storage/covers/'.$oldCoverFile))) {
                    @unlink(public_path('storage/covers/'.$oldCoverFile));
                }
            }
            $cover = $request->file('cover');
            $namaFile = time().'.'.$cover->getClientOriginalExtension();
            Storage::disk('public')->putFileAs('covers', $cover, $namaFile);
            $validatedData['cover'] = 'covers/'.$namaFile;

            if (!file_exists(public_path('storage/covers'))) {
                @mkdir(public_path('storage/covers'), 0777, true);
            }
            @copy(storage_path('app/public/covers/'.$namaFile), public_path('storage/covers/'.$namaFile));
        }

        $book->update($validatedData);

        return redirect()->route('admin.books.index')->with('success', 'Berhasil memperbarui data buku');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $book = Book::findOrFail($id);

        if ($book->cover) {
            $oldCoverFile = basename($book->cover);
            Storage::disk('public')->delete('covers/'.$oldCoverFile);
            if (file_exists(public_path('storage/covers/'.$oldCoverFile))) {
                @unlink(public_path('storage/covers/'.$oldCoverFile));
            }
        }

        $book->delete();

        return redirect()->route('admin.books.index')->with('success', 'Berhasil menghapus data buku');
    }
}
