@extends('layouts.customer')
@section('title', 'Your details - BarberBook PH')
@section('back', route('customer.book.shops'))
@push('head')<link rel="stylesheet" href="{{ asset('css/customer.css') }}">@endpush
@section('content')
@include('customer.partials.stepbar', ['cur' => 2])
@php($c = $d['contact'])
<h2 class="up">Who is booking?</h2>
<p class="small muted">Booking at {{ $shop->name }}.
    @guest You are booking as a guest. <a href="{{ route('login') }}">Sign in</a> if you have an account.@endguest
    @auth Signed in as {{ auth()->user()->name }}. Change anything below if this booking is for someone else.@endauth</p>
<form method="post" action="{{ route('customer.book.details.save') }}" class="card col">
    @csrf
    <div><label class="lbl" for="name">Full name</label><input class="input" id="name" name="name" value="{{ old('name', $c['name']) }}" autocomplete="name" required maxlength="80"></div>
    <div><label class="lbl" for="mobile">Mobile number</label><input class="input" id="mobile" name="mobile" type="tel" inputmode="tel" value="{{ old('mobile', $c['mobile']) }}" autocomplete="tel" placeholder="0917 123 4567" required>
        <div class="tiny muted">The shop may call you if something changes.</div></div>
    <div><label class="lbl" for="email">Email (optional)</label><input class="input" id="email" name="email" type="email" value="{{ old('email', $c['email']) }}" autocomplete="email" maxlength="120">
        <div class="tiny muted">Add it if you want a confirmation and a reminder an hour before. Without it, we only show your booking link on screen.</div></div>
    <p class="tiny muted">Your details are used only for your booking (RA 10173).</p>
    <button class="btn block" type="submit">Continue</button>
</form>
@endsection
