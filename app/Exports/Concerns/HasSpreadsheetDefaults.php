<?php

namespace App\Exports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

trait HasSpreadsheetDefaults
{
    /**
     * Simpan teks sebagai teks agar nilai seperti "=1+1" tidak dianggap rumus Excel.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            return parent::bindValue($cell, $value);
        }

        $cell->setValueExplicit($value === null ? '' : (string) $value, DataType::TYPE_STRING);

        return true;
    }

    /**
     * Bekukan baris judul agar tetap terlihat saat lembar digulir.
     */
    public function freezePane(): string
    {
        return 'A2';
    }

    /**
     * Aktifkan filter pada semua kolom dan baris yang berisi data.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => static function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->setAutoFilter('A1:'.$sheet->getHighestColumn().$sheet->getHighestRow());
            },
        ];
    }
}
