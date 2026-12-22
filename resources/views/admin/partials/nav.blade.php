<ul class="space-y-1">
    @foreach ($nav as [$route, $match, $label, $badge])
        <li>
            <a href="{{ route($route) }}" class="adm-nav-link" @if (request()->routeIs($match)) aria-current="page" @endif>
                <span>{{ $label }}</span>
                @if ($badge)<span class="adm-badge bg-saffron text-aubergine">{{ $badge }}</span>@endif
            </a>
        </li>
    @endforeach
</ul>
<div class="mt-6 space-y-2 border-t border-line-on-dark pt-5">
    <a href="{{ route('home') }}" class="adm-nav-link" target="_blank" rel="noopener">View the website<span class="sr-only"> (opens in a new tab)</span> ↗</a>
    @if ($admin)<p class="px-4 text-sm text-muted-on-dark">Signed in as {{ $admin->email }}</p>@endif
    <form method="POST" action="{{ route('admin.logout') }}" class="px-1">
        @csrf
        <button type="submit" class="adm-nav-link w-full">Sign out</button>
    </form>
</div>
