@extends('layouts.owner')
@section('title', 'Customers - BarberBook PH')
@section('content')
<div class="oh"><div class="tiny up b muted">Admin</div><h1>Customers</h1></div>
@include('partials.admin-tabs')
<form class="card row wrap" method="get" action="{{ route('admin.customers') }}" style="align-items:flex-end">
    <div><label class="lbl" for="q">Search</label><input class="input" id="q" name="q" value="{{ $q }}" placeholder="Name, mobile or email"></div>
    <button class="btn sm" type="submit">Search</button>
</form>
<div class="card col" style="margin-top:12px">
<div class="scroll-x"><table class="t">
    <thead><tr><th>Name</th><th>Mobile</th><th>Email</th><th>Type</th><th>Bookings</th><th>Done</th><th>Cancelled or no-show</th><th>Spent</th><th>Last booking</th></tr></thead>
    <tbody>
    @forelse ($rows as $p)
        <tr><td><b>{{ $p->name }}</b></td><td>{{ $p->mobile ?: 'none' }}</td><td>{{ $p->email ?: 'none' }}</td><td>{{ $p->type }}</td><td>{{ $p->count }}</td><td>{{ $p->done }}</td><td>{{ $p->lost }}</td><td>{{ \App\Support\Fmt::money($p->spent) }}</td><td>{{ \App\Support\Fmt::dateShort($p->last) }}</td></tr>
    @empty
        <tr><td colspan="9" class="muted">No customers yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
@include('partials.pager')
</div>
@endsection
