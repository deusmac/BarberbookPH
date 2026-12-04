@extends('layouts.app')
@section('title', 'Reset password - BarberBook PH')
@section('body_class', 'role-c')
@section('body')
<div class="authwrap">
    <a class="logo" href="{{ url('/') }}">BARBER<b>BOOK</b> PH</a>
    <form class="card col" method="post" action="{{ route('password.email') }}">
        @csrf
        <h2>Reset your password</h2>
        @if ($errors->any())<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
        <p class="small muted">Enter your account email. We will send a link that works for 60 minutes.</p>
        <div><label class="lbl" for="email">Email</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus></div>
        <button class="btn block" type="submit">Send reset link</button>
        <p class="small muted"><a href="{{ route('login') }}">Back to sign in</a></p>
    </form>
    @include('partials.theme-switch')
</div>
@endsection
