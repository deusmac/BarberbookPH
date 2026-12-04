@extends('layouts.app')
@section('body_class', 'role-c')
@section('body')
<div class="site">
    <header class="cbar">
        <div class="wrapin">
            @hasSection('back')
                <a class="btn icon sm secondary backbtn" href="@yield('back')" aria-label="Back">&larr;</a>
            @endif
            <a class="logo" href="{{ auth()->check() && ! auth()->user()->isOwner() ? route('customer.home') : route('landing') }}">BARBER<b>BOOK</b> PH</a>
            <nav class="topnav" aria-label="Main">
                <a href="{{ route('customer.book.shops') }}" class="{{ request()->routeIs('customer.book*') ? 'on' : '' }}">Book a haircut</a>
                @auth
                    <a href="{{ route('customer.bookings') }}" class="{{ request()->routeIs('customer.bookings*') ? 'on' : '' }}">My bookings</a>
                    <a href="{{ route('customer.profile') }}" class="{{ request()->routeIs('customer.profile*') ? 'on' : '' }}">Profile</a>
                @else
                    <a href="{{ route('guest.find') }}" class="{{ request()->routeIs('guest.*') ? 'on' : '' }}">Find my booking</a>
                @endauth
            </nav>
            <span class="grow"></span>
            @auth
                <form method="post" action="{{ route('logout') }}" class="topout">@csrf<button class="btn secondary sm" type="submit">Sign out</button></form>
            @else
                <a class="btn secondary sm" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </header>
    <main class="cmain @yield('wide')">
        @if (false)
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
        <a href="{{ route('customer.book.shops') }}" class="{{ request()->routeIs('customer.book*') ? 'on' : '' }}">Book</a>
        @auth
            <a href="{{ route('customer.bookings') }}" class="{{ request()->routeIs('customer.bookings*') ? 'on' : '' }}">Bookings</a>
            <a href="{{ route('customer.profile') }}" class="{{ request()->routeIs('customer.profile*') ? 'on' : '' }}">Profile</a>
        @else
            <a href="{{ route('guest.find') }}" class="{{ request()->routeIs('guest.*') ? 'on' : '' }}">My booking</a>
            <a href="{{ route('login') }}">Sign in</a>
        @endauth
    </nav>
</div>
@endsection
