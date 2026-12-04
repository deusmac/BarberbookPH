@extends('layouts.owner')
@section('title', 'Admin settings - BarberBook PH')
@section('content')
<h2 class="up">Admin settings</h2>
<p class="small muted">Only admin accounts see this page. {{ $customers }} customer {{ Str::plural('account', $customers) }} registered.</p>
<form class="card col" method="post" action="{{ route('admin.settings.update') }}" style="max-width:560px">
    @csrf @method('PUT')
    @include('partials.theme-picker')
    @if ($shop)
        <h3>Partner shop</h3>
        <div><label class="lbl" for="name">Shop name</label><input class="input" id="name" name="name" value="{{ old('name', $shop->name) }}" required></div>
        <div><label class="lbl" for="area">Area</label><input class="input" id="area" name="area" value="{{ old('area', $shop->area) }}" required></div>
        <div><label class="lbl" for="address">Address</label><input class="input" id="address" name="address" value="{{ old('address', $shop->address) }}"></div>
    @endif
    <button class="btn" type="submit">Save</button>
</form>
<div class="card col" style="max-width:560px;margin-top:14px">
    <h3>Staff accounts</h3>
    <ul class="plain">@foreach ($owners as $u)<li><span class="b">{{ $u->name }}</span> <span class="muted small">{{ $u->email }}</span> <span class="badge">{{ $u->role }}</span></li>@endforeach</ul>
</div>
@endsection
