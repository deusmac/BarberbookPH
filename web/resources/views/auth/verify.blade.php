@extends('layouts.app')
@section('title', 'Verify your email - BarberBook PH')
@section('body_class', 'role-c')
@section('body')
<div class="authwrap">
    <a class="logo" href="{{ url('/') }}">BARBER<b>BOOK</b> PH</a>
    <div class="card col">
        <h2>Verify your email</h2>
        <p class="small muted">We sent a link to {{ auth()->user()->email }}. Open it to confirm your booking. You can browse without verifying.</p>
        <form method="post" action="{{ route('verification.send') }}">@csrf<button class="btn block" type="submit">Send the link again</button></form>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn secondary block" type="submit">Sign out</button></form>
    </div>
    @include('partials.theme-switch')
</div>
@endsection
