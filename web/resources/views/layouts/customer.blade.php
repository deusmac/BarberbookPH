@extends('layouts.app')
@section('body_class', 'role-c')
@section('body')
<div class="site">
    <header class="cbar">
        <div class="wrapin">
            @hasSection('back')
                <a class="btn icon sm secondary backbtn" href="@yield('back')" aria-label="Back">&larr;</a>
            @endif
            <a class="logo" href="{{ route('customer.home') }}">BARBER<b>BOOK</b> PH</a>
            <nav class="topnav" aria-label="Main">
                <a href="{{ route('customer.home') }}" class="{{ request()->routeIs('customer.home', 'customer.shop*', 'customer.book*') ? 'on' : '' }}">Home</a>
                <a href="{{ route('customer.styles') }}" class="{{ request()->routeIs('customer.styles') ? 'on' : '' }}">Styles</a>
                <a href="{{ route('customer.bookings') }}" class="{{ request()->routeIs('customer.bookings*') ? 'on' : '' }}">My bookings</a>
                <a href="{{ route('customer.profile') }}" class="{{ request()->routeIs('customer.profile*') ? 'on' : '' }}">Profile</a>
            </nav>
            <span class="grow"></span>
            <form method="post" action="{{ route('logout') }}" class="topout">@csrf<button class="btn secondary sm" type="submit">Sign out</button></form>
        </div>
    </header>
    <main class="cmain @yield('wide')">
        @if (auth()->user() && ! auth()->user()->hasVerifiedEmail())
            <div class="card soft" role="status">Verify your email to confirm bookings.
                <form method="post" action="{{ route('verification.send') }}" style="display:inline">@csrf<button class="btn sm secondary" type="submit">Send the link</button></form>
            </div>
        @endif
        @if ($errors->any())
            <div class="card soft" role="alert"><ul class="plain">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
    @include('partials.site-footer')
    <nav class="ctabs" aria-label="Customer">
        <a href="{{ route('customer.home') }}" class="{{ request()->routeIs('customer.home', 'customer.shop*', 'customer.book*') ? 'on' : '' }}">Home</a>
        <a href="{{ route('customer.styles') }}" class="{{ request()->routeIs('customer.styles') ? 'on' : '' }}">Styles</a>
        <a href="{{ route('customer.bookings') }}" class="{{ request()->routeIs('customer.bookings*') ? 'on' : '' }}">Bookings</a>
        <a href="{{ route('customer.profile') }}" class="{{ request()->routeIs('customer.profile*') ? 'on' : '' }}">Profile</a>
    </nav>
</div>
@endsection
