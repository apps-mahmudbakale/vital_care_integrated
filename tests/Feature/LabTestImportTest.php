<?php

namespace Tests\Feature;

use App\Livewire\Settings\Laboratory\LabTestManager;
use App\Models\LabCategory;
use App\Models\LabTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class LabTestImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_import_creates_categories_and_attaches_tests(): void
    {
        $csv = "name,category,default price\n"
            . "Full Blood Count,Haematology,1500\n"
            . "Lipid Panel, Biochemistry ,2500\n";

        Livewire::test(LabTestManager::class)
            ->set('excelFile', UploadedFile::fake()->createWithContent('lab-tests.csv', $csv))
            ->call('importExcel')
            ->assertHasNoErrors();

        $haematology = LabCategory::where('name', 'Haematology')->firstOrFail();
        $biochemistry = LabCategory::where('name', 'Biochemistry')->firstOrFail();

        $fbc = LabTest::where('name', 'Full Blood Count')->firstOrFail();
        $lipid = LabTest::where('name', 'Lipid Panel')->firstOrFail();

        $this->assertSame($haematology->id, $fbc->lab_category_id);
        $this->assertSame($biochemistry->id, $lipid->lab_category_id);
        $this->assertSame(1500.0, (float) $fbc->price);
        $this->assertSame(2500.0, (float) $lipid->price);
        $this->assertSame('lab', $fbc->serviceItem->category);
    }

    public function test_excel_import_updates_existing_test_without_duplicating_it(): void
    {
        $category = LabCategory::create(['name' => 'Haematology']);
        LabTest::create([
            'lab_category_id' => $category->id,
            'name' => 'Full Blood Count',
            'price' => 1000,
        ]);

        $csv = "name,category,price\nFull Blood Count,Haematology,1750\n";

        Livewire::test(LabTestManager::class)
            ->set('excelFile', UploadedFile::fake()->createWithContent('lab-tests.csv', $csv))
            ->call('importExcel')
            ->assertHasNoErrors();

        $this->assertSame(1, LabCategory::count());
        $this->assertSame(1, LabTest::count());
        $this->assertSame(1750.0, (float) LabTest::firstOrFail()->price);
    }
}
