<?php

namespace Tests\Feature;

use App\Livewire\Settings\Laboratory\LabParameterManager;
use App\Models\Branch;
use App\Models\LabCategory;
use App\Models\LabParameter;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LabResultItem;
use App\Models\LabTemplate;
use App\Models\LabTemplateItem;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LabParameterDataTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_parameter_manager_saves_and_edits_data_type(): void
    {
        Livewire::test(LabParameterManager::class)
            ->set('name', 'Hemoglobin')
            ->set('data_type', LabParameter::DATA_NUMBER)
            ->call('save')
            ->assertHasNoErrors();

        $parameter = LabParameter::where('name', 'Hemoglobin')->firstOrFail();

        $this->assertSame(LabParameter::DATA_NUMBER, $parameter->data_type);

        Livewire::test(LabParameterManager::class)
            ->call('edit', $parameter->id)
            ->assertSet('data_type', LabParameter::DATA_NUMBER)
            ->assertSee('value="Hemoglobin"', false)
            ->assertSee('value="number" selected', false)
            ->set('data_type', LabParameter::DATA_DECIMAL)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(LabParameter::DATA_DECIMAL, $parameter->fresh()->data_type);
    }

    public function test_findings_form_renders_controls_for_each_data_type(): void
    {
        $labRequest = $this->makeLabRequest();

        $text = LabParameter::create(['name' => 'Appearance', 'data_type' => LabParameter::DATA_TEXT]);
        $longText = LabParameter::create(['name' => 'Microscopy', 'data_type' => LabParameter::DATA_LONG_TEXT]);
        $number = LabParameter::create(['name' => 'WBC', 'data_type' => LabParameter::DATA_NUMBER]);
        $decimal = LabParameter::create(['name' => 'Hb', 'data_type' => LabParameter::DATA_DECIMAL]);
        $date = LabParameter::create(['name' => 'Collected On', 'data_type' => LabParameter::DATA_DATE]);
        $datetime = LabParameter::create(['name' => 'Reported At', 'data_type' => LabParameter::DATA_DATETIME]);

        $items = collect([$text, $longText, $number, $decimal, $date, $datetime])
            ->mapWithKeys(function (LabParameter $parameter) use ($labRequest) {
                $item = LabTemplateItem::create([
                    'lab_template_id' => $labRequest->test->template_id,
                    'lab_parameter_id' => $parameter->id,
                    'reference' => 'Ref',
                    'unit' => 'unit',
                ]);

                return [$parameter->data_type => $item];
            });

        $html = view('lab-requests.findings', compact('labRequest'))->render();

        $this->assertStringContainsString('<textarea name="items[' . $items['long_text']->id . ']"', $html);
        $this->assertStringContainsString('type="number"', $html);
        $this->assertStringContainsString('step="1"', $html);
        $this->assertStringContainsString('step="any"', $html);
        $this->assertStringContainsString('type="date"', $html);
        $this->assertStringContainsString('type="datetime-local"', $html);
        $this->assertStringContainsString('Type: Long Text', $html);
    }

    public function test_findings_validation_rejects_values_that_do_not_match_data_type(): void
    {
        $labRequest = $this->makeLabRequest();
        $user = User::factory()->create();
        $user->branches()->attach($labRequest->branch_id);

        $parameter = LabParameter::create([
            'name' => 'Collected On',
            'data_type' => LabParameter::DATA_DATE,
        ]);

        $item = LabTemplateItem::create([
            'lab_template_id' => $labRequest->test->template_id,
            'lab_parameter_id' => $parameter->id,
        ]);

        $this->actingAs($user)
            ->withSession(['active_branch_id' => $labRequest->branch_id])
            ->from(route('app.lab-requests.findings', $labRequest))
            ->post(route('app.lab-requests.add_findings'), [
                'lab_id' => $labRequest->id,
                'patient_id' => $labRequest->patient_id,
                'lab_test_id' => $labRequest->test_id,
                'items' => [$item->id => 'not-a-date'],
            ])
            ->assertSessionHasErrors('items.' . $item->id);
    }

    public function test_long_text_result_values_can_exceed_255_characters(): void
    {
        $labRequest = $this->makeLabRequest();

        $parameter = LabParameter::create([
            'name' => 'Microscopy',
            'data_type' => LabParameter::DATA_LONG_TEXT,
        ]);

        $item = LabTemplateItem::create([
            'lab_template_id' => $labRequest->test->template_id,
            'lab_parameter_id' => $parameter->id,
        ]);

        $result = LabResult::create([
            'patient_id' => $labRequest->patient_id,
            'lab_request_id' => $labRequest->id,
            'lab_test_id' => $labRequest->test_id,
            'lab_template_id' => $labRequest->test->template_id,
            'user_id' => $labRequest->user_id,
        ]);

        $value = str_repeat('a', 500);

        LabResultItem::create([
            'lab_result_id' => $result->id,
            'lab_template_item_id' => $item->id,
            'value' => $value,
        ]);

        $this->assertDatabaseHas('lab_result_items', [
            'lab_result_id' => $result->id,
            'lab_template_item_id' => $item->id,
            'value' => $value,
        ]);
    }

    private function makeLabRequest(): LabRequest
    {
        $branch = Branch::factory()->create();
        $user = User::factory()->create();
        $patient = Patient::factory()->create(['branch_id' => $branch->id]);

        $category = LabCategory::create(['name' => 'Haematology ' . uniqid()]);
        $template = LabTemplate::create(['name' => 'Panel ' . uniqid()]);

        $test = LabTest::create([
            'lab_category_id' => $category->id,
            'name' => 'Test ' . uniqid(),
            'price' => 1000,
            'template_id' => $template->id,
        ]);

        return LabRequest::create([
            'patient_id' => $patient->id,
            'test_id' => $test->id,
            'user_id' => $user->id,
            'priority' => 'Routine',
            'status' => 'Pending',
            'branch_id' => $branch->id,
        ]);
    }
}
