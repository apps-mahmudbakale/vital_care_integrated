<div class="card-header bg-white border-bottom">
    <form method="GET" action="" id="debtorFilterForm">
        <div class="row g-3">
            @php
                $filters = [
                    ['name' => 'branch_id',  'label' => 'Branch',         'all' => 'All Branches',        'items' => $branches ?? []],
                    ['name' => 'patient_id', 'label' => 'Patient',        'all' => 'All Patients',        'items' => $debtorPatients ?? $patients ?? []],
                    ['name' => 'plan_id',    'label' => 'Insurance Plan', 'all' => 'All Insurance Plans', 'items' => $plans ?? []],
                ];
            @endphp

            @foreach($filters as $f)
                <div class="col-md-4">
                    <label for="{{ $f['name'] }}" class="form-label">Filter By {{ $f['label'] }}</label>
                    <select name="{{ $f['name'] }}" id="{{ $f['name'] }}"
                            class="form-select select2-debtor-filter"
                            data-placeholder="{{ $f['all'] }}">
                        <option value="">{{ $f['all'] }}</option>
                        @foreach($f['items'] as $item)
                            <option value="{{ $item->id }}" @selected(request($f['name']) == $item->id)>
                                @if($f['name'] === 'patient_id')
                                    {{ $item->user->firstname ?? '' }} {{ $item->user->lastname ?? '' }}
                                    ({{ $item->hospital_no ?? '' }})
                                @else
                                    {{ $item->name }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
    </form>
</div>
