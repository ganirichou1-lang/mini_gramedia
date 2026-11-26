<?php

namespace App\Exports;

use App\Exports\Concerns\HasSpreadsheetDefaults;
use App\Exports\Concerns\HasTableStyles;
use App\Models\Book;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use UnexpectedValueException;

class BooksExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use HasSpreadsheetDefaults;
    use HasTableStyles;

    /**
     * Ambil semua buku beserta kategorinya, lalu urutkan berdasarkan ID.
     *
     * @return Collection<int, Book>
     */
    public function collection(): Collection
    {
        return Book::with('category')->orderBy('id')->get();
    }

    /**
     * Tentukan nama kolom yang ditampilkan di file Excel.
     */
    public function headings(): array
    {
        return [
            'ID',
            'Judul',
            'Kategori',
            'Penulis',
            'Penerbit',
            'Harga',
            'Bahasa',
            'Jumlah Halaman',
            'Tanggal Rilis',
            'Deskripsi',
            'Sampul',
        ];
    }

    /**
     * Tentukan nama lembar kerja di dalam file Excel.
     */
    public function title(): string
    {
        return 'Buku';
    }

    /**
     * Ubah satu data buku menjadi baris Excel.
     *
     * @param  Book  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        // Hentikan proses dengan jelas jika baris bukan data buku.
        if (! $row instanceof Book) {
            throw new UnexpectedValueException('Books export rows must be books.');
        }

        return [
            $row->id,
            $row->title,
            $row->category?->name ?? '-',
            $row->writer,
            $row->publisher,
            $row->price,
            $row->languange,
            $row->page_of_book,
            $row->release_data,
            $row->description,
            $row->cover,
        ];
    }
}
