<div>
    <div class="card">

        {{-- Header --}}
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Admissions</h5>
            </div>
        </div>

        {{-- Navigation Tabs --}}
        <div class="nav-align-top nav-tabs-shadow">

            <ul class="nav nav-tabs nav-fill" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'inbound' ? 'active' : '' }}"
                            wire:click="setTab('inbound')"
                            role="tab"
                            aria-selected="{{ $tab === 'inbound' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-inbox icon-sm me-1_5"></i>
                            Inbound
                            @if($inboundCount > 0)
                                <span class="badge rounded-pill badge-center h-px-20 w-px-20 bg-label-danger ms-1_5">
                                    {{ $inboundCount }}
                                </span>
                            @endif
                        </span>
                        <i class="icon-base ti tabler-inbox icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'active' ? 'active' : '' }}"
                            wire:click="setTab('active')"
                            role="tab"
                            aria-selected="{{ $tab === 'active' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-user-check icon-sm me-1_5"></i>
                            Active Admissions
                        </span>
                        <i class="icon-base ti tabler-user-check icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'discharged' ? 'active' : '' }}"
                            wire:click="setTab('discharged')"
                            role="tab"
                            aria-selected="{{ $tab === 'discharged' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-user-x icon-sm me-1_5"></i>
                            Discharged
                        </span>
                        <i class="icon-base ti tabler-user-x icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'beds' ? 'active' : '' }}"
                            wire:click="setTab('beds')"
                            role="tab"
                            aria-selected="{{ $tab === 'beds' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-bed icon-sm me-1_5"></i>
                            Bed Status
                        </span>
                        <i class="icon-base ti tabler-bed icon-sm d-sm-none"></i>
                    </button>
                </li>
            </ul>

            {{-- Tab Content — only the active tab's component is mounted --}}
            <div class="tab-content">
                @if($tab === 'inbound')
                    <livewire:admissions.inbound-admissions wire:key="admissions-inbound" />
                @elseif($tab === 'active')
                    <livewire:admissions.active-admissions wire:key="admissions-active" />
                @elseif($tab === 'discharged')
                    <livewire:admissions.discharged-admissions wire:key="admissions-discharged" />
                @elseif($tab === 'beds')
                    <livewire:admissions.bed-status wire:key="admissions-beds" />
                @endif
            </div>

        </div>

    </div>
</div>

@script
<script>
    // Persist the selected tab in the URL hash (no query params) so refresh
    // and browser back/forward restore it.
    (() => {
        const VALID_ADMISSION_TABS = ['inbound', 'active', 'discharged', 'beds'];

        const syncTabFromHash = () => {
            const hash = window.location.hash.replace('#', '');
            if (VALID_ADMISSION_TABS.includes(hash) && hash !== $wire.get('tab')) {
                $wire.call('setTab', hash);
            }
        };

        $wire.on('admission-tab-changed', () => {
            const tab = $wire.get('tab');
            if (window.location.hash !== '#' + tab) {
                history.pushState(null, '', '#' + tab);
            }
        });

        window.addEventListener('hashchange', syncTabFromHash);
        window.addEventListener('popstate', syncTabFromHash);

        syncTabFromHash();
    })();
</script>
@endscript
