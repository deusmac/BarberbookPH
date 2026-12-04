@extends('layouts.owner')
@section('title', 'All bookings - BarberBook PH')
@section('content')
<div class="oh"><div class="tiny up b muted">Admin</div><h1>All bookings</h1></div>
@include('partials.admin-tabs')
<form class="card row wrap" method="get" action="{{ route('admin.bookings') }}" style="align-items:flex-end">
    <div><label class="lbl" for="q">Search</label><input class="input" id="q" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Name, mobile, email, reference"></div>
    <div><label class="lbl" for="status">Status</label><select class="input" id="status" name="status"><option value="">All</option>@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="lbl" for="shop">Shop</label><select class="input" id="shop" name="shop"><option value="">All</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected((int) ($f['shop'] ?? 0) === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div><label class="lbl" for="from">From</label><input class="input" type="date" id="from" name="from" value="{{ $f['from'] ?? '' }}"></div>
    <div><label class="lbl" for="to">To</label><input class="input" type="date" id="to" name="to" value="{{ $f['to'] ?? '' }}"></div>
    <button class="btn sm" type="submit">Filter</button>
    <a class="btn secondary sm" href="{{ route('admin.bookings') }}">Clear</a>
    <a class="btn secondary sm" href="{{ route('admin.bookings.export', request()->query()) }}">Export CSV</a>
</form>
<div class="card col" style="margin-top:12px">@include('admin.partials.table', ['list' => $rows])@include('partials.pager')</div>
@endsection
