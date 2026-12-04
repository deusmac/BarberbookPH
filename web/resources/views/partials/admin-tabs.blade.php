<nav class="row wrap" style="margin-bottom:14px" aria-label="Admin sections">
    @foreach ([['admin.dashboard', 'Overview'], ['admin.bookings', 'All bookings'], ['admin.customers', 'Customers'], ['admin.settings', 'Settings']] as [$r, $l])
        <a class="chip {{ request()->routeIs($r) ? 'on' : '' }}" href="{{ route($r) }}">{{ $l }}</a>
    @endforeach
</nav>
