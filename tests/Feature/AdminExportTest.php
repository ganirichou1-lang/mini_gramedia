<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class AdminExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_excel_files_for_books_packages_and_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = BookCategory::create(['name' => 'Fiksi', 'slug' => 'fiksi']);
        Book::create([
            'cover' => 'covers/book.jpg',
            'title' => 'Contoh Buku',
            'price' => 50000,
            'description' => 'Deskripsi buku',
            'languange' => 'Indonesia',
            'publisher' => 'Penerbit Contoh',
            'writer' => 'Penulis Contoh',
            'release_data' => '2026-01-01',
            'page_of_book' => 100,
            'book_category_id' => $category->id,
        ]);
        SubscriptionPackage::create([
            'name' => 'Paket Bulanan',
            'description' => 'Deskripsi paket',
            'color' => '#123456',
            'prices' => 100000,
        ]);

        $exports = [
            ['admin.exports.books', 'buku.xlsx', 'Contoh Buku', 'Buku'],
            ['admin.exports.subscription-packages', 'paket-langganan.xlsx', 'Paket Bulanan', 'Paket Langganan'],
            ['admin.exports.book-categories', 'kategori-buku.xlsx', 'Fiksi', 'Kategori Buku'],
        ];

        foreach ($exports as [$route, $fileName, $expectedValue, $sheetTitle]) {
            $response = $this->actingAs($admin)->get(route($route));
            $response->assertOk()->assertDownload($fileName);

            $spreadsheet = $this->loadDownloadedSpreadsheet($response);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame($expectedValue, $sheet->getCell('B2')->getValue());
            $this->assertSame($sheetTitle, $sheet->getTitle());
            $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertSame('A1:'.$sheet->getHighestColumn().$sheet->getHighestRow(), $sheet->getAutoFilter()->getRange());
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function test_book_export_keeps_formula_like_titles_as_text(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = BookCategory::create(['name' => 'Fiksi', 'slug' => 'fiksi']);
        Book::create([
            'cover' => 'covers/book.jpg',
            'title' => '=1+1',
            'price' => 50000,
            'description' => 'Deskripsi buku',
            'languange' => 'Indonesia',
            'publisher' => 'Penerbit Contoh',
            'writer' => 'Penulis Contoh',
            'release_data' => '2026-01-01',
            'page_of_book' => 100,
            'book_category_id' => $category->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.exports.books'));
        $spreadsheet = $this->loadDownloadedSpreadsheet($response);
        $cell = $spreadsheet->getActiveSheet()->getCell('B2');
        $this->assertSame('=1+1', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
        $spreadsheet->disconnectWorksheets();
    }

    public function test_non_admin_cannot_download_excel_files(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.exports.books'))
            ->assertRedirect(route('home'));
    }

    private function loadDownloadedSpreadsheet(TestResponse $response): Spreadsheet
    {
        $path = $response->baseResponse->getFile()->getPathname();

        try {
            return IOFactory::load($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
