<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme"
     id="layout-navbar">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
            <i class="icon-base ti tabler-menu-2 icon-md"></i>
        </a>
    </div>

    <div class="navbar-nav-right d-flex align-items-center justify-content-end" id="navbar-collapse">
        <!-- Search -->
        <div class="navbar-nav align-items-center flex-grow-1">
            <livewire:navbar-search />
        </div>

        <!-- /Search -->

        <ul class="navbar-nav flex-row align-items-center ms-md-auto">
            <li class="nav-item dropdown-language dropdown">
                <a
                    class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill"
                    href="javascript:void(0);"
                    data-bs-toggle="dropdown">
                    <i class="icon-base ti tabler-language icon-22px text-heading"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-language="en" data-text-direction="ltr">
                            <span>English</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-language="fr" data-text-direction="ltr">
                            <span>French</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-language="ar" data-text-direction="rtl">
                            <span>Arabic</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0);" data-language="de" data-text-direction="ltr">
                            <span>German</span>
                        </a>
                    </li>
                </ul>
            </li>
            <!--/ Language -->

            <!-- Style Switcher -->
            <li class="nav-item dropdown">
                <a
                    class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill"
                    id="nav-theme"
                    href="javascript:void(0);"
                    data-bs-toggle="dropdown">
                    <i class="icon-base ti tabler-sun icon-22px theme-icon-active text-heading"></i>
                    <span class="d-none ms-2" id="nav-theme-text">Toggle theme</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="nav-theme-text">
                    <li>
                        <button
                            type="button"
                            class="dropdown-item align-items-center active"
                            data-bs-theme-value="light"
                            aria-pressed="false">
                            <span><i class="icon-base ti tabler-sun icon-22px me-3" data-icon="sun"></i>Light</span>
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            class="dropdown-item align-items-center"
                            data-bs-theme-value="dark"
                            aria-pressed="true">
                        <span
                        ><i class="icon-base ti tabler-moon-stars icon-22px me-3" data-icon="moon-stars"></i
                            >Dark</span
                        >
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            class="dropdown-item align-items-center"
                            data-bs-theme-value="system"
                            aria-pressed="false">
                        <span
                        ><i
                                class="icon-base ti tabler-device-desktop-analytics icon-22px me-3"
                                data-icon="device-desktop-analytics"></i
                            >System</span
                        >
                        </button>
                    </li>
                </ul>
            </li>
            <!-- / Style Switcher-->

            <!-- Quick links  -->
            <li class="nav-item dropdown-shortcuts navbar-dropdown dropdown">
                <a
                    class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill"
                    href="javascript:void(0);"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="outside"
                    aria-expanded="false">
                    <i class="icon-base ti tabler-layout-grid-add icon-22px text-heading"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-0">
                    <div class="dropdown-menu-header border-bottom">
                        <div class="dropdown-header d-flex align-items-center py-3">
                            <h6 class="mb-0 me-auto">Shortcuts</h6>
                            <a
                                href="javascript:void(0)"
                                class="dropdown-shortcuts-add py-2 btn btn-text-secondary rounded-pill btn-icon"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                title="Add shortcuts"
                            ><i class="icon-base ti tabler-plus icon-20px text-heading"></i
                                ></a>
                        </div>
                    </div>
                    <div class="dropdown-shortcuts-list scrollable-container">
                        @php $shortcutSettings = \App\Services\BranchSettingsService::resolve(session('active_branch_id')); @endphp

                        {{-- Row 1: Patients + Create Patient --}}
                        @if($shortcutSettings->show_patients)
                        @can('read-patients')
                        <div class="row row-bordered overflow-visible g-0">
                            <div class="dropdown-shortcuts-item col">
                                <span class="dropdown-shortcuts-icon rounded-circle mb-3">
                                    <i class="icon-base ti tabler-users icon-26px text-heading"></i>
                                </span>
                                <a href="{{ route('app.patients.index') }}" class="stretched-link">Patients</a>
                                <small>Patient List</small>
                            </div>
                            <div class="dropdown-shortcuts-item col">
                                <span class="dropdown-shortcuts-icon rounded-circle mb-3">
                                    <i class="icon-base ti tabler-user-plus icon-26px text-heading"></i>
                                </span>
                                <a href="{{ route('app.patients.create') }}" class="stretched-link">Create Patient</a>
                                <small>Register New</small>
                            </div>
                        </div>
                        @endcan
                        @endif

                        {{-- Row 2: Authentication (Users + Roles) --}}
                        @can('read-users')
                        <div class="row row-bordered overflow-visible g-0">
                            <div class="dropdown-shortcuts-item col">
                                <span class="dropdown-shortcuts-icon rounded-circle mb-3">
                                    <i class="icon-base ti tabler-lock icon-26px text-heading"></i>
                                </span>
                                <a href="{{ route('app.users.index') }}" class="stretched-link">Users</a>
                                <small>User Management</small>
                            </div>
                            @can('read-roles')
                            <div class="dropdown-shortcuts-item col">
                                <span class="dropdown-shortcuts-icon rounded-circle mb-3">
                                    <i class="icon-base ti tabler-shield-lock icon-26px text-heading"></i>
                                </span>
                                <a href="{{ route('app.roles.index') }}" class="stretched-link">Roles</a>
                                <small>Permissions</small>
                            </div>
                            @endcan
                        </div>
                        @endcan

                        {{-- Row 3: Settings + License --}}
                        <div class="row row-bordered overflow-visible g-0">
                            @can('read-settings')
                            <div class="dropdown-shortcuts-item col">
                                <span class="dropdown-shortcuts-icon rounded-circle mb-3">
                                    <i class="icon-base ti tabler-settings icon-26px text-heading"></i>
                                </span>
                                <a href="{{ route('app.settings.index') }}" class="stretched-link">Settings</a>
                                <small>System Settings</small>
                            </div>
                            @endcan
                            @role('super-admin')
                            <div class="dropdown-shortcuts-item col">
                                <span class="dropdown-shortcuts-icon rounded-circle mb-3">
                                    <i class="icon-base ti tabler-license icon-26px text-heading"></i>
                                </span>
                                <a href="{{ route('app.license.index') }}" class="stretched-link">License</a>
                                <small>License Management</small>
                            </div>
                            @endrole
                        </div>
                    </div>
                </div>
            </li>
            <!-- Quick links -->

            <!-- Branch Switcher -->
            @auth
            @if(app(App\Settings\SystemSettings::class)->show_branches)
            <livewire:branch-switcher />
            @endif
            @endauth
            <!--/ Branch Switcher -->

            <!-- Notification -->
            <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-3 me-xl-2">
                <a
                    class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill"
                    href="javascript:void(0);"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="outside"
                    aria-expanded="false">
                    <span class="position-relative">
                      <i class="icon-base ti tabler-bell icon-22px text-heading"></i>
                      @auth
                      @php $unreadCount = auth()->user()->unreadNotifications->count(); @endphp
                      @if($unreadCount > 0)
                      <span class="badge rounded-pill bg-danger badge-dot badge-notifications border"></span>
                      @endif
                      @endauth
                    </span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end p-0">
                    <li class="dropdown-menu-header border-bottom">
                        <div class="dropdown-header d-flex align-items-center py-3">
                            <h6 class="mb-0 me-auto">Notifications</h6>
                            <div class="d-flex align-items-center h6 mb-0">
                                @auth
                                @if($unreadCount > 0)
                                <span class="badge bg-label-primary me-2">{{ $unreadCount }} New</span>
                                @endif
                                <form action="{{ route('app.notifications.read-all') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="dropdown-notifications-all p-2 btn btn-icon"
                                        data-bs-toggle="tooltip" data-bs-placement="top" title="Mark all as read">
                                        <i class="icon-base ti tabler-mail-opened text-heading"></i>
                                    </button>
                                </form>
                                @endauth
                            </div>
                        </div>
                    </li>
                    <li class="dropdown-notifications-list scrollable-container">
                        <ul class="list-group list-group-flush">
                            @auth
                            @forelse(auth()->user()->notifications()->latest()->take(10)->get() as $notif)
                            @php
                                $data    = $notif->data;
                                $isRead  = !is_null($notif->read_at);
                                $icon    = match($data['event'] ?? '') {
                                    'accepted'  => 'tabler-circle-check text-success',
                                    'declined'  => 'tabler-circle-x text-danger',
                                    'started'   => 'tabler-video text-primary',
                                    'completed' => 'tabler-trophy text-warning',
                                    'requested' => 'tabler-stethoscope text-info',
                                    default     => 'tabler-bell text-secondary',
                                };
                            @endphp
                            <li class="list-group-item list-group-item-action dropdown-notifications-item {{ $isRead ? 'marked-as-read' : '' }}">
                                <a href="{{ route('app.notifications.read', $notif->id) }}" class="d-flex text-body text-decoration-none">
                                    <div class="flex-shrink-0 me-3">
                                        <div class="avatar">
                                            <span class="avatar-initial rounded-circle bg-label-{{ $isRead ? 'secondary' : 'primary' }}">
                                                <i class="icon-base ti {{ $icon }}"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="small mb-1 {{ $isRead ? 'text-muted' : '' }}">{{ $data['subject'] ?? 'Consultation Update' }}</h6>
                                        <small class="mb-1 d-block text-body">{{ \Illuminate\Support\Str::limit($data['message'] ?? '', 60) }}</small>
                                        <small class="text-body-secondary">{{ $notif->created_at->diffForHumans() }}</small>
                                    </div>
                                    @if(!$isRead)
                                    <div class="flex-shrink-0 ms-2">
                                        <span class="badge badge-dot bg-primary"></span>
                                    </div>
                                    @endif
                                </a>
                            </li>
                            @empty
                            <li class="list-group-item text-center py-4 text-muted">
                                <i class="ti tabler-bell-off d-block mb-2" style="font-size:1.5rem;"></i>
                                No notifications yet
                            </li>
                            @endforelse
                            @endauth
                        </ul>
                    </li>
                    @if($shortcutSettings->show_video_call ?? true)
                    <li class="border-top">
                        <div class="d-grid p-4">
                            <a class="btn btn-primary btn-sm d-flex justify-content-center" href="{{ route('app.online-consultations.index') }}">
                                <small class="align-middle">View all consultations</small>
                            </a>
                        </div>
                    </li>
                    @endif
                </ul>
            </li>
            <!--/ Notification -->

            <!-- User -->
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a
                    class="nav-link dropdown-toggle hide-arrow p-0"
                    href="javascript:void(0);"
                    data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                        <img src="../../assets/img/avatars/1.png" alt class="rounded-circle" />
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item mt-0" href="pages-account-settings-account.html">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-2">
                                    <div class="avatar avatar-online">
                                        <img src="../../assets/img/avatars/1.png" alt class="rounded-circle" />
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0">John Doe</h6>
                                    <small class="text-body-secondary">Admin</small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li>
                        <div class="dropdown-divider my-1 mx-n2"></div>
                    </li>
                    <li>
                        <a class="dropdown-item" href="pages-profile-user.html">
                            <i class="icon-base ti tabler-user me-3 icon-md"></i
                            ><span class="align-middle">My Profile</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="pages-account-settings-account.html">
                            <i class="icon-base ti tabler-settings me-3 icon-md"></i
                            ><span class="align-middle">Settings</span>
                        </a>
                    </li>
                    
                    <li>
                        <div class="dropdown-divider my-1 mx-n2"></div>
                    </li>
                    <li>
                        <div class="d-grid px-2 pt-2 pb-1">
            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-danger d-flex" style="width:100%;">
                    <small class="align-middle">Logout</small>
                    <i class="icon-base ti tabler-logout ms-2 icon-14px"></i>
                </button>
            </form>
        </div>
                    </li>
                </ul>
            </li>
            <!--/ User -->
        </ul>
    </div>
</nav>
