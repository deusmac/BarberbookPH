@extends('layouts.owner')
@section('title', 'Admin overview - BarberBook PH')
@section('content')
<div class="oh"><div class="tiny up b muted">Admin</div><h1>Overview</h1></div>
@include('partials.admin-tabs')
<div class="kpis">
    <div class="card kpi"><b>{{ $total }}</b><span>Total bookings</span></div>
    <div class="card kpi"><b>{{ $today }}</b><span>Today</span></div>
    <div class="card kpi"><b>{{ $week }}</b><span>Next 7 days</span></div>
    <div class="card kpi"><b>{{ $month }}</b><span>Made in last 30 days</span></div>
</div>
<div class="kpis" style="margin-top:12px">
    <div class="card kpi"><b>{{ $people }}</b><span>Different customers</span></div>
    <div class="card kpi"><b>{{ $guests }}</b><span>Guest bookings</span></div>
    <div class="card kpi"><b>{{ $accounts }}</b><span>Bookings by accounts</span></div>
    <div class="card kpi"><b>{{ \App\Support\Fmt::money($revenue) }}</b><span>Earned (done)</span></div>
</div>
<p class="small muted">Expected from upcoming bookings: {{ \App\Support\Fmt::money($expected) }}. Prices are the sample prices set in Services.</p>

<div class="grid2 rgrid" style="margin-top:14px">
    <div class="card col" style="grid-column:1/-1">
        <h3>Bookings per day (14 days back, 14 days ahead)</h3>
        @php($mx = max(1, max($days)))
        @php($n = count($days))
        @php($bw = 100 / $n)
        <svg class="ochart" viewBox="0 0 100 52" preserveAspectRatio="none" role="img" aria-label="Bookings per day" style="height:170px">
            @foreach (array_keys($days) as $i => $k)
                @php($v = $days[$k])
                <rect x="{{ $i * $bw + $bw * 0.15 }}" y="{{ 46 - $v / $mx * 42 }}" width="{{ $bw * 0.7 }}" height="{{ max(0.4, $v / $mx * 42) }}" fill="{{ $k === $today_key ? 'var(--accent, #D97757)' : 'var(--blue)' }}"><title>{{ \App\Support\Fmt::dateShort($k) }}: {{ $v }}</title></rect>
            @endforeach
        </svg>
        <div class="row sp tiny muted"><span>{{ \App\Support\Fmt::dateShort(array_key_first($days)) }}</span><span>Today highlighted</span><span>{{ \App\Support\Fmt::dateShort(array_key_last($days)) }}</span></div>
    </div>
    <div class="card col">
        <h3>Busiest hours</h3>
        @php($hm = max(1, max($hours)))
        @foreach ($hours as $h => $v)
            <div class="row small"><span style="width:64px">{{ \App\Support\Fmt::time($h * 60) }}</span><span style="flex:1;background:var(--line, #ddd);height:10px"><span style="display:block;height:10px;width:{{ $v / $hm * 100 }}%;background:var(--blue)"></span></span><b style="width:28px;text-align:right">{{ $v }}</b></div>
        @endforeach
    </div>
    <div class="card col">
        <h3>Busiest days of the week</h3>
        @php($wm = max(1, max($weekdays)))
        @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $i => $dn)
            <div class="row small"><span style="width:84px">{{ $dn }}</span><span style="flex:1;background:var(--line, #ddd);height:10px"><span style="display:block;height:10px;width:{{ $weekdays[$i + 1] / $wm * 100 }}%;background:var(--blue)"></span></span><b style="width:28px;text-align:right">{{ $weekdays[$i + 1] }}</b></div>
        @endforeach
    </div>
    <div class="card col">
        <h3>By status</h3>
        @foreach (\App\Models\Booking::STATUSES as $k => $label)<div class="row sp small"><span>{{ $label }}</span><b>{{ $status[$k] ?? 0 }}</b></div>@endforeach
    </div>
    <div class="card col">
        <h3>Top styles</h3>
        @forelse ($topStyles as $name => $c)<div class="row sp small"><span>{{ $name }}</span><b>{{ $c }}</b></div>@empty<span class="small muted">No data yet.</span>@endforelse
        <h3 style="margin-top:10px">Top barbers</h3>
        @forelse ($topBarbers as $name => $c)<div class="row sp small"><span>{{ $name }}</span><b>{{ $c }}</b></div>@empty<span class="small muted">No data yet.</span>@endforelse
    </div>
</div>

<div class="card col" style="margin-top:14px">
    <div class="row sp"><h3>Latest bookings</h3><a class="btn secondary sm" href="{{ route('admin.bookings') }}">See all</a></div>
    @include('admin.partials.table', ['list' => $recent])
</div>
@endsection
