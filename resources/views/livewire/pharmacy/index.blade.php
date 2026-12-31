<div>
    <div class="card">

        {{-- Navigation Tabs --}}
        <div class="nav-align-top nav-tabs-shadow">
            <ul class="nav nav-tabs nav-fill" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'pending' ? 'active' : '' }}"
                            wire:click="setTab('pending')"
                            role="tab"
                            aria-selected="{{ $tab === 'pending' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-clock icon-sm me-1_5"></i>
                            Pending Requests
                            <span class="badge rounded-pill badge-center h-px-20 w-px-20 bg-label-warning ms-1_5" id="badge-pending">
                                {{ $pendingCount }}
                            </span>
                        </span>
                        <i class="icon-base ti tabler-clock icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'packaged' ? 'active' : '' }}"
                            wire:click="setTab('packaged')"
                            role="tab"
                            aria-selected="{{ $tab === 'packaged' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-package icon-sm me-1_5"></i>
                            Awaiting Collection
                            <span class="badge rounded-pill badge-center h-px-20 w-px-20 bg-label-secondary ms-1_5" id="badge-packaged">
                                {{ $packagedCount }}
                            </span>
                        </span>
                        <i class="icon-base ti tabler-package icon-sm d-sm-none"></i>
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link {{ $tab === 'history' ? 'active' : '' }}"
                            wire:click="setTab('history')"
                            role="tab"
                            aria-selected="{{ $tab === 'history' ? 'true' : 'false' }}">
                        <span class="d-none d-sm-inline-flex align-items-center">
                            <i class="icon-base ti tabler-history icon-sm me-1_5"></i>
                            History
                            <span class="badge rounded-pill badge-center h-px-20 w-px-20 bg-label-secondary ms-1_5" id="badge-history">
                                {{ $historyCount }}
                            </span>
                        </span>
                        <i class="icon-base ti tabler-history icon-sm d-sm-none"></i>
                    </button>
                </li>
            </ul>

            {{-- Tab Content — only the active tab's component is mounted --}}
            <div class="tab-content">
                @if($tab === 'pending')
                    <livewire:pharmacy.pending-requests wire:key="pharmacy-pending" />
                @elseif($tab === 'packaged')
                    <livewire:pharmacy.packaged-requests wire:key="pharmacy-packaged" />
                @elseif($tab === 'history')
                    <livewire:pharmacy.history-requests wire:key="pharmacy-history" />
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
        const VALID_PHARMACY_TABS = ['pending', 'packaged', 'history'];

        const syncTabFromHash = () => {
            const hash = window.location.hash.replace('#', '');
            if (VALID_PHARMACY_TABS.includes(hash) && hash !== $wire.get('tab')) {
                $wire.call('setTab', hash);
            }
        };

        $wire.on('pharmacy-tab-changed', () => {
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
