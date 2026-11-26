<?php

namespace App\Exports;

use App\Exports\Concerns\HasSpreadsheetDefaults;
use App\Exports\Concerns\HasTableStyles;
use App\Models\BookCategory;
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

class BookCategoriesExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use HasSpreadsheetDefaults;
    use HasTableStyles;

    /**
     * Ambil semua kategori beserta jumlah bukunya, lalu urutkan berdasarkan ID.
     *
     * @return Collection<int, BookCategory>
     */
    public function collection(): Collection
    {
        return BookCategory::withCount('books')->orderBy('id')->get();
    }

    /**
     * Tentukan nama kolom yang ditampilkan di file Excel.
     */
    public function headings(): array
    {
        return ['ID', 'Nama Kategori', 'Jumlah Buku'];
    }

    /**
     * Tentukan nama lembar kerja di dalam file Excel.
     */
    public function title(): string
    {
        return 'Kategori Buku';
    }

    /**
     * Ubah satu data kategori menjadi baris Excel.
     *
     * @param  BookCategory  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        // Hentikan proses dengan jelas jika baris bukan data kategori.
        if (! $row instanceof BookCategory) {
            throw new UnexpectedValueException('Book category export rows must be book categories.');
        }

        return [
            $row->id,
            $row->name,
            $row->books_count,
        ];
    }
}
