@props(['tabs', 'active'])

<ul class="nav nav-tabs mb-4" role="tablist">
    @foreach($tabs as $key => $label)
    <li class="nav-item" role="presentation">
        <a class="nav-link {{ $active === $key ? 'active' : '' }}"
           href="{{ request()->fullUrlWithQuery(['tab' => $key, 'page' => 1]) }}"
           {{ $active === $key ? 'aria-current="page"' : '' }}>
            {{ $label }}
        </a>
    </li>
    @endforeach
</ul>
