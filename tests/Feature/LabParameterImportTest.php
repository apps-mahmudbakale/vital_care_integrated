<?php

namespace Tests\Feature;

use App\Livewire\Settings\Laboratory\LabParameterManager;
use App\Models\LabParameter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class LabParameterImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_import_creates_parameters_with_data_types(): void
    {
        $csv = "name,data_type\n"
            . "WBC,number\n"
            . "Microscopy,Long Text\n"
            . "Collected On,date\n"
            . "Notes,\n";

        Livewire::test(LabParameterManager::class)
            ->set('excelFile', UploadedFile::fake()->createWithContent('parameters.csv', $csv))
            ->call('importExcel')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('lab_parameters', ['name' => 'WBC', 'data_type' => 'number']);
        $this->assertDatabaseHas('lab_parameters', ['name' => 'Microscopy', 'data_type' => 'long_text']);
        $this->assertDatabaseHas('lab_parameters', ['name' => 'Collected On', 'data_type' => 'date']);
        $this->assertDatabaseHas('lab_parameters', ['name' => 'Notes', 'data_type' => 'text']);
    }

    public function test_excel_import_accepts_type_alias_and_updates_existing_parameter(): void
    {
        LabParameter::create(['name' => 'WBC', 'data_type' => LabParameter::DATA_TEXT]);

        $csv = "name,type\nWBC,decimal\nHb,decimal\n";

        Livewire::test(LabParameterManager::class)
            ->set('excelFile', UploadedFile::fake()->createWithContent('parameters.csv', $csv))
            ->call('importExcel')
            ->assertHasNoErrors();

        $this->assertSame(2, LabParameter::count());
        $this->assertSame(
            LabParameter::DATA_DECIMAL,
            LabParameter::where('name', 'WBC')->firstOrFail()->data_type
        );
        $this->assertDatabaseHas('lab_parameters', ['name' => 'Hb', 'data_type' => 'decimal']);
    }

    public function test_excel_import_skips_rows_with_invalid_data_type(): void
    {
        $csv = "name,data_type\nBad Parameter,colour\nGood Parameter,text\n";

        Livewire::test(LabParameterManager::class)
            ->set('excelFile', UploadedFile::fake()->createWithContent('parameters.csv', $csv))
            ->call('importExcel')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('lab_parameters', ['name' => 'Bad Parameter']);
        $this->assertDatabaseHas('lab_parameters', ['name' => 'Good Parameter', 'data_type' => 'text']);
    }
}
