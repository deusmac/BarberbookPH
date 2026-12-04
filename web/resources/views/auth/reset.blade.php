@extends('layouts.app')
@section('title', 'Choose a new password - BarberBook PH')
@section('body_class', 'role-c')
@section('body')
<div class="authwrap">
    <a class="logo" href="{{ url('/') }}">BARBER<b>BOOK</b> PH</a>
    <form class="card col" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <h2>Choose a new password</h2>
        @if ($errors->any())<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
        <div><label class="lbl" for="email">Email</label><input class="input" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required></div>
        <div><label class="lbl" for="password">New password</label><input class="input" id="password" name="password" type="password" autocomplete="new-password" required autofocus></div>
        <div><label class="lbl" for="password_confirmation">Confirm new password</label><input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <button class="btn block" type="submit">Change password</button>
    </form>
    @include('partials.theme-switch')
</div>
@endsection
