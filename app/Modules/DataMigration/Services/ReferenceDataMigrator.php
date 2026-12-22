<?php

namespace App\Modules\DataMigration\Services;

use App\Models\User;
use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Migrates FMC Kumo reference/master data required by clinical records:
 * departments, staff users, wards/beds, clinics, specialties, appointment
 * types, vital references, payment methods, ICD-10 diagnoses, drugs,
 * procedures, radiology tests, lab tests/templates and HMO plans.
 */
class ReferenceDataMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'reference',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = ['total' => 0, 'success' => 0, 'skipped' => 0, 'failed' => 0];
        $only = $options['only'] ?? null;

        $steps = [
            'departments' => fn () => $this->simpleLookup('main_department', 'departments'),
            'appointment_types' => fn () => $this->simpleLookup('main_appointmenttype', 'appointment_types'),
            'specialties' => fn () => $this->specialties(),
            'clinics' => fn () => $this->simpleLookup('main_clinic', 'clinics', ['location' => null]),
            'payment_methods' => fn () => $this->simpleLookup('main_paymentmethod', 'payment_methods'),
            'vital_references' => fn () => $this->vitalReferences(),
            'icd10' => fn () => $this->icd10(),
            'staff' => fn () => $this->staff(),
            'wards_beds' => fn () => $this->wardsBeds(),
            'drugs' => fn () => $this->drugs(),
            'procedures' => fn () => $this->procedures(),
            'radiology' => fn () => $this->radiology(),
            'laboratory' => fn () => $this->laboratory(),
            'hmo' => fn () => $this->hmo(),
        ];

        foreach ($steps as $name => $step) {
            if ($only && $only !== 'all' && $only !== $name) {
                continue;
            }
            try {
                $result = $step();
                $stats['total'] += $result['total'];
                $stats['success'] += $result['success'];
                $stats['skipped'] += $result['skipped'];
                $stats['failed'] += $result['failed'];
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'reference', null, null, $name.': '.$e->getMessage());
            }
        }

        $batch->update([
            'status' => 'completed',
            'finished_at' => now(),
            'total_records' => $stats['total'],
            'successful_records' => $stats['success'],
            'skipped_records' => $stats['skipped'],
            'failed_records' => $stats['failed'],
            'processed_records' => $stats['total'],
        ]);

        return $batch;
    }

    private function tally(): array
    {
        return ['total' => 0, 'success' => 0, 'skipped' => 0, 'failed' => 0];
    }

    private function merge(array &$stats, array $r): void
    {
        foreach (['total', 'success', 'skipped', 'failed'] as $k) {
            $stats[$k] += $r[$k] ?? 0;
        }
    }

    /** name-only lookup tables: main_X.id/name → target table id/name */
    private function simpleLookup(string $srcTable, string $dstTable, array $extra = []): array
    {
        $stats = $this->tally();
        if (! $this->source->tableExists($srcTable)) {
            return $stats;
        }

        $this->source->chunk($srcTable, 'id', 500, null, function ($row) use (&$stats, $srcTable, $dstTable, $extra) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $id = $this->resolver->lookupId($dstTable, Str::limit($name, 250, ''), $extra);
            if ($id) {
                $this->resolver->markMapped($srcTable, (int) $row->id, $dstTable, $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        return $stats;
    }

    private function specialties(): array
    {
        $stats = $this->tally();
        $this->source->chunk('main_specialty', 'id', 500, null, function ($row) use (&$stats) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $id = $this->resolver->lookupId('specialties', Str::limit($name, 250, ''));
            if ($id) {
                $this->resolver->markMapped('main_specialty', (int) $row->id, 'specialties', $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        return $stats;
    }

    private function vitalReferences(): array
    {
        $stats = $this->tally();
        $this->source->chunk('main_vital', 'id', 500, null, function ($row) use (&$stats) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $unit = trim((string) ($row->unit ?? ''));
            $label = $unit !== '' ? "{$name} ({$unit})" : $name;
            $id = $this->resolver->lookupId('vital_references', Str::limit($label, 250, ''), [
                'min_value' => $row->limit_low,
                'max_value' => $row->limit_high,
                'unit' => $unit !== '' ? Str::limit($unit, 40, '') : null,
            ]);
            if ($id) {
                $this->resolver->markMapped('main_vital', (int) $row->id, 'vital_references', $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        return $stats;
    }

    /** main_diagnosis is the ICD dictionary (95k rows incl. hierarchy). */
    private function icd10(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        $this->source->chunk('main_diagnosis', 'id', 1000, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $code = trim((string) ($row->code ?? ''));
            $name = trim((string) ($row->name ?? ''));
            if ($code === '' && $name === '') {
                $stats['skipped']++;
                return;
            }

            $existing = DB::connection($target)->table('icd10s')
                ->where('number', $code !== '' ? $code : '—')->where('name', Str::limit($name, 250, ''))->value('id')
                ?? DB::connection($target)->table('icd10s')->where('number', $code !== '' ? $code : '—')->value('id');

            if ($existing) {
                $this->resolver->markMapped('main_diagnosis', (int) $row->id, 'icd10s', (int) $existing);
                $stats['skipped']++;
                return;
            }

            $id = (int) DB::connection($target)->table('icd10s')->insertGetId([
                'number' => Str::limit($code !== '' ? $code : '—', 40, ''),
                'name' => Str::limit($name !== '' ? $name : $code, 250, ''),
                'group' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->resolver->markMapped('main_diagnosis', (int) $row->id, 'icd10s', $id);
            $stats['success']++;
        });

        return $stats;
    }

    /** auth_user → users; main_staff → staff_profiles. */
    private function staff(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        // Departments must exist first for staff_profiles.department_id.
        $deptMap = collect(DB::connection($target)->table('departments')->pluck('id', 'name'))
            ->map(fn ($id) => (int) $id)->all();
        $srcDepts = $this->source->pluck('main_department', 'name');

        $this->source->chunk('auth_user', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $authId = (int) $row->id;

            $existing = $this->resolver->mappedId('auth_user', $authId, 'users');
            if ($existing) {
                $stats['skipped']++;
                return;
            }

            // main_staff is a multi-table-inheritance child: PK is user_ptr_id → auth_user.id.
            $staff = $this->source->rows('main_staff', ['user_ptr_id' => $authId], 1)->first();
            // main_staff.department_id references main_department.id; srcDepts is [id => name].
            $deptName = $staff?->department_id ? ($srcDepts[$staff->department_id] ?? null) : null;

            $userId = (int) DB::connection($target)->table('users')->insertGetId([
                'firstname' => Str::limit((string) ($row->first_name ?: $row->username), 250, ''),
                'lastname' => Str::limit((string) ($row->last_name ?: ''), 250, ''),
                'phone' => null,
                'email' => $row->email ?: 'staff-'.$authId.'@fmc-kumo.migrated',
                'password' => bcrypt(\Illuminate\Support\Str::random(16)),
                'created_at' => SourceTime::dt($row->date_joined) ?: now(),
                'updated_at' => now(),
            ]);

            $this->resolver->markMapped('auth_user', $authId, 'users', $userId);

            if ($staff) {
                $deptTargetId = $deptName ? ($deptMap[$deptName] ?? null) : null;
                $positionName = $staff->job_position_id
                    ? DB::connection('fmc_source')->table('main_position')->where('id', $staff->job_position_id)->value('name')
                    : null;

                DB::connection($target)->table('staff_profiles')->insert([
                    'user_id' => $userId,
                    'department_id' => $deptTargetId,
                    'employee_id' => 'FMC-'.$authId,
                    'job_title' => $positionName ? Str::limit($positionName, 120, '') : null,
                    'employment_type' => 'full_time',
                    'status' => 'active',
                    'gender' => in_array(strtolower((string) $staff->gender), ['m', 'male']) ? 'male' : (in_array(strtolower((string) $staff->gender), ['f', 'female']) ? 'female' : null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $stats['success']++;
        });

        return $stats;
    }

    private function wardsBeds(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        $this->source->chunk('admissions_ward', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $id = $this->resolver->lookupId('wards', Str::limit($name, 250, ''), [
                'location' => 'FMC Kumo',
                'description' => $row->labour_ward ? 'Labour ward' : null,
            ]);
            if ($id) {
                $this->resolver->markMapped('admissions_ward', (int) $row->id, 'wards', $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        $this->source->chunk('admissions_bed', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? 'Bed '.$row->id));
            $wardId = $row->ward_id ? $this->resolver->mappedId('admissions_ward', (int) $row->ward_id, 'wards') : null;

            $existing = DB::connection($target)->table('beds')->where('name', $name)
                ->when($wardId, fn ($q) => $q->where('ward_id', $wardId))->value('id')
                ?? DB::connection($target)->table('beds')->where('name', $name)->value('id');

            if ($existing) {
                $this->resolver->markMapped('admissions_bed', (int) $row->id, 'beds', (int) $existing);
                $stats['skipped']++;
                return;
            }

            $id = (int) DB::connection($target)->table('beds')->insertGetId([
                'ward_id' => $wardId,
                'name' => Str::limit($name, 120, ''),
                'price' => 0,
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('admissions_bed', (int) $row->id, 'beds', $id);
            $stats['success']++;
        });

        return $stats;
    }

    private function drugs(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        // Lookups first.
        $lookups = [
            'pharmacy_category' => ['table' => 'drug_categories', 'parent' => 'category_id'],
            'pharmacy_form' => ['table' => 'drug_forms'],
            'pharmacy_generic' => ['table' => 'drug_generics', 'parent' => 'category_id'],
            'pharmacy_uom' => ['table' => 'drug_uoms'],
            'pharmacy_manufacturer' => ['table' => 'drug_manufacturers'],
        ];
        foreach ($lookups as $src => $cfg) {
            if (! $this->source->tableExists($src)) {
                continue;
            }
            $this->source->chunk($src, 'id', 500, null, function ($row) use (&$stats, $cfg, $src) {
                $stats['total']++;
                $name = trim((string) ($row->name ?? ''));
                if ($name === '') {
                    $stats['skipped']++;
                    return;
                }
                $extra = [];
                if (isset($cfg['parent']) && ! empty($row->category_id)) {
                    $extra[$cfg['parent']] = $this->resolver->mappedId('pharmacy_category', (int) $row->category_id, 'drug_categories');
                }
                if ($src === 'pharmacy_form') {
                    $extra['is_active'] = true;
                }
                if ($src === 'pharmacy_uom') {
                    $extra['abbreviation'] = Str::limit($name, 20, '');
                    $extra['is_active'] = true;
                }
                $id = $this->resolver->lookupId($cfg['table'], Str::limit($name, 250, ''), $extra);
                if ($id) {
                    $this->resolver->markMapped($src, (int) $row->id, $cfg['table'], $id);
                    $stats['success']++;
                } else {
                    $stats['failed']++;
                }
            });
        }

        // pharmacy_drug has no category_id; derive it via generic → category.
        $genericCategory = DB::connection('fmc_source')->table('pharmacy_generic')
            ->pluck('category_id', 'id')->map(fn ($v) => $v ? (int) $v : null)->all();
        $fallbackCategoryId = (int) (DB::connection($target)->table('drug_categories')->orderBy('id')->value('id') ?? 0);

        $this->source->chunk('pharmacy_drug', 'id', 500, null, function ($row) use (&$stats, $target, $genericCategory, $fallbackCategoryId) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }

            $existing = $this->resolver->mappedId('pharmacy_drug', (int) $row->id, 'drugs');
            if ($existing) {
                $stats['skipped']++;
                return;
            }

            $genericSrcId = $row->generic_id ? (int) $row->generic_id : null;
            $genericTargetId = $genericSrcId ? $this->resolver->mappedId('pharmacy_generic', $genericSrcId, 'drug_generics') : null;
            $catSrcId = $genericSrcId ? ($genericCategory[$genericSrcId] ?? null) : null;
            $drugCategoryId = $catSrcId
                ? $this->resolver->mappedId('pharmacy_category', (int) $catSrcId, 'drug_categories')
                : null;

            $id = (int) DB::connection($target)->table('drugs')->insertGetId([
                'drug_category_id' => $drugCategoryId ?: $fallbackCategoryId,
                'drug_form_id' => $row->form_id ? $this->resolver->mappedId('pharmacy_form', (int) $row->form_id, 'drug_forms') : null,
                'drug_uom_id' => $row->uom_id ? $this->resolver->mappedId('pharmacy_uom', (int) $row->uom_id, 'drug_uoms') : null,
                'manufacturer_id' => $row->manufacturer_id ? $this->resolver->mappedId('pharmacy_manufacturer', (int) $row->manufacturer_id, 'drug_manufacturers') : null,
                'generic_id' => $genericTargetId,
                'name' => Str::limit($name, 250, ''),
                'price' => 0,
                'threshold' => $row->low_stock_threshold ?? 0,
                'weight' => $row->weight,
                'is_active' => (bool) $row->active,
                'stock_quantity' => 0,
                'status' => (int) (bool) $row->active,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->resolver->markMapped('pharmacy_drug', (int) $row->id, 'drugs', $id);
            $stats['success']++;
        });

        return $stats;
    }

    private function procedures(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        $this->source->chunk('procedures_category', 'id', 500, null, function ($row) use (&$stats) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $id = $this->resolver->lookupId('procedure_categories', Str::limit($name, 250, ''));
            if ($id) {
                $this->resolver->markMapped('procedures_category', (int) $row->id, 'procedure_categories', $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        $this->source->chunk('procedures_procedure', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            if ($this->resolver->mappedId('procedures_procedure', (int) $row->id, 'procedures')) {
                $stats['skipped']++;
                return;
            }
            $id = (int) DB::connection($target)->table('procedures')->insertGetId([
                'procedure_category_id' => $row->category_id ? $this->resolver->mappedId('procedures_category', (int) $row->category_id, 'procedure_categories') : null,
                'name' => Str::limit($name, 250, ''),
                'price' => 0,
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('procedures_procedure', (int) $row->id, 'procedures', $id);
            $stats['success']++;
        });

        return $stats;
    }

    private function radiology(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        $this->source->chunk('radiology_category', 'id', 500, null, function ($row) use (&$stats) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $id = $this->resolver->lookupId('radiology_categories', Str::limit($name, 250, ''));
            if ($id) {
                $this->resolver->markMapped('radiology_category', (int) $row->id, 'radiology_categories', $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        $this->source->chunk('radiology_scan', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            if ($this->resolver->mappedId('radiology_scan', (int) $row->id, 'radiology_tests')) {
                $stats['skipped']++;
                return;
            }
            $id = (int) DB::connection($target)->table('radiology_tests')->insertGetId([
                'radiology_category_id' => $row->category_id ? $this->resolver->mappedId('radiology_category', (int) $row->category_id, 'radiology_categories') : null,
                'name' => Str::limit($name, 250, ''),
                'price' => 0,
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('radiology_scan', (int) $row->id, 'radiology_tests', $id);
            $stats['success']++;
        });

        return $stats;
    }

    /** lab categories, tests, templates, parameters and template items. */
    private function laboratory(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        $this->source->chunk('lab_category', 'id', 500, null, function ($row) use (&$stats) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $id = $this->resolver->lookupId('lab_categories', Str::limit($name, 250, ''));
            if ($id) {
                $this->resolver->markMapped('lab_category', (int) $row->id, 'lab_categories', $id);
                $stats['success']++;
            } else {
                $stats['failed']++;
            }
        });

        // lab_template (label) → lab_templates
        $this->source->chunk('lab_template', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $label = trim((string) ($row->label ?? ''));
            if ($label === '') {
                $stats['skipped']++;
                return;
            }
            $existing = $this->resolver->mappedId('lab_template', (int) $row->id, 'lab_templates');
            if ($existing) {
                $stats['skipped']++;
                return;
            }
            $id = (int) DB::connection($target)->table('lab_templates')->insertGetId([
                'name' => Str::limit($label, 250, ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('lab_template', (int) $row->id, 'lab_templates', $id);
            $stats['success']++;
        });

        // lab_parameter (name, data_type) → lab_parameters
        $this->source->chunk('lab_parameter', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $existing = DB::connection($target)->table('lab_parameters')->where('name', Str::limit($name, 250, ''))->value('id');
            if (! $existing) {
                $existing = (int) DB::connection($target)->table('lab_parameters')->insertGetId([
                    'name' => Str::limit($name, 250, ''),
                    'data_type' => $row->data_type ? Str::limit((string) $row->data_type, 60, '') : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $this->resolver->markMapped('lab_parameter', (int) $row->id, 'lab_parameters', (int) $existing);
            $stats['success']++;
        });

        // lab_templatedata → lab_template_items (template_id, label_id→parameter, reference)
        $this->source->chunk('lab_templatedata', 'id', 1000, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $templateId = $row->template_id ? $this->resolver->mappedId('lab_template', (int) $row->template_id, 'lab_templates') : null;
            $paramId = $row->label_id ? $this->resolver->mappedId('lab_parameter', (int) $row->label_id, 'lab_parameters') : null;
            if (! $templateId || ! $paramId) {
                $stats['skipped']++;
                return;
            }
            if ($this->resolver->mappedId('lab_templatedata', (int) $row->id, 'lab_template_items')) {
                $stats['skipped']++;
                return;
            }
            $id = (int) DB::connection($target)->table('lab_template_items')->insertGetId([
                'lab_template_id' => $templateId,
                'lab_parameter_id' => $paramId,
                'reference' => $row->reference ? Str::limit((string) $row->reference, 250, '') : null,
                'unit' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('lab_templatedata', (int) $row->id, 'lab_template_items', $id);
            $stats['success']++;
        });

        // lab_lab → lab_tests (name, category, template)
        $this->source->chunk('lab_lab', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            if ($this->resolver->mappedId('lab_lab', (int) $row->id, 'lab_tests')) {
                $stats['skipped']++;
                return;
            }
            $id = (int) DB::connection($target)->table('lab_tests')->insertGetId([
                'lab_category_id' => $row->category_id ? $this->resolver->mappedId('lab_category', (int) $row->category_id, 'lab_categories') : null,
                'name' => Str::limit($name, 250, ''),
                'price' => 0,
                'description' => $row->service_code ? 'Service code: '.$row->service_code : null,
                'template_id' => $row->template_id ? $this->resolver->mappedId('lab_template', (int) $row->template_id, 'lab_templates') : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('lab_lab', (int) $row->id, 'lab_tests', $id);
            $stats['success']++;
        });

        return $stats;
    }

    /** main_hmocompany → hmo_groups; main_plan → hmo_plans. */
    private function hmo(): array
    {
        $stats = $this->tally();
        $target = 'fmc_target';

        $this->source->chunk('main_hmocompany', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            $existing = DB::connection($target)->table('hmo_groups')->where('name', Str::limit($name, 250, ''))->value('id');
            if (! $existing) {
                $existing = (int) DB::connection($target)->table('hmo_groups')->insertGetId([
                    'name' => Str::limit($name, 250, ''),
                    'phone' => $row->phone,
                    'email' => $row->email,
                    'address' => $row->address,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $this->resolver->markMapped('main_hmocompany', (int) $row->id, 'hmo_groups', (int) $existing);
            $stats['success']++;
        });

        $this->source->chunk('main_plan', 'id', 500, null, function ($row) use (&$stats, $target) {
            $stats['total']++;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                return;
            }
            if ($this->resolver->mappedId('main_plan', (int) $row->id, 'hmo_plans')) {
                $stats['skipped']++;
                return;
            }
            $id = (int) DB::connection($target)->table('hmo_plans')->insertGetId([
                'name' => Str::limit($name, 250, ''),
                'code' => 'FMC-PLAN-'.$row->id,
                'phone' => $row->phone,
                'email' => $row->email,
                'hmo_id' => $row->hmo_id ? $this->resolver->mappedId('main_hmocompany', (int) $row->hmo_id, 'hmo_groups') : null,
                'enrollment_amount' => $row->enrollment_amount,
                'signup_amount' => $row->signup_amount,
                'max_no' => $row->maximum_beneficiaries,
                'is_insurance' => (bool) $row->is_insurance,
                'is_default' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->resolver->markMapped('main_plan', (int) $row->id, 'hmo_plans', $id);
            $stats['success']++;
        });

        return $stats;
    }

    private function logError(?int $batchId, string $module, ?string $table, ?int $recordId, string $message): void
    {
        DB::connection('fmc_target')->table('migration_errors')->insert([
            'batch_id' => $batchId,
            'module' => $module,
            'source_table' => $table,
            'source_record_id' => $recordId,
            'message' => Str::limit($message, 1000, ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
