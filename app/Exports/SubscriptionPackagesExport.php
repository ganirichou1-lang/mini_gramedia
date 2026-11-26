<?php

namespace App\Exports;

use App\Exports\Concerns\HasSpreadsheetDefaults;
use App\Exports\Concerns\HasTableStyles;
use App\Models\SubscriptionPackage;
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

class SubscriptionPackagesExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use HasSpreadsheetDefaults;
    use HasTableStyles;

    /**
     * Ambil semua paket langganan, lalu urutkan berdasarkan ID.
     *
     * @return Collection<int, SubscriptionPackage>
     */
    public function collection(): Collection
    {
        return SubscriptionPackage::orderBy('id')->get();
    }

    /**
     * Tentukan nama kolom yang ditampilkan di file Excel.
     */
    public function headings(): array
    {
        return ['ID', 'Nama Paket', 'Deskripsi', 'Warna', 'Harga'];
    }

    /**
     * Tentukan nama lembar kerja di dalam file Excel.
     */
    public function title(): string
    {
        return 'Paket Langganan';
    }

    /**
     * Ubah satu data paket menjadi baris Excel.
     *
     * @param  SubscriptionPackage  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        // Hentikan proses dengan jelas jika baris bukan data paket langganan.
        if (! $row instanceof SubscriptionPackage) {
            throw new UnexpectedValueException('Subscription package export rows must be subscription packages.');
        }

        return [
            $row->id,
            $row->name,
            $row->description,
            $row->color,
            $row->prices,
        ];
    }
}
