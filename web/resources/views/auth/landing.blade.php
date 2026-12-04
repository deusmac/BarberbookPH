@extends('layouts.app')
@section('title', 'BarberBook PH - Book your barber online')
@section('body_class', 'role-c')
@section('body')
<div class="site landing">
    <header class="cbar">
        <div class="wrapin">
            <a class="logo" href="{{ url('/') }}">BARBER<b>BOOK</b> PH</a>
            <span class="grow"></span>
            <a class="btn secondary sm" href="{{ route('guest.find') }}">Find my booking</a>
            <a class="btn secondary sm" href="{{ route('login') }}">Sign in</a>
            <a class="btn sm" href="{{ route('customer.book.shops') }}">Book now</a>
        </div>
    </header>
    <main>
        <section class="lhero"><div class="wrapin lhero-in">
            <div>
                <h1>Book your haircut online. Get the cut you asked for.</h1>
                <p class="lead">Pick a barber and a time, save your haircut preferences once, and skip the waiting line. Your barber reads your card before the first snip.</p>
                <div class="row wrap" style="margin-top:18px">
                    <a class="btn" href="{{ route('customer.book.shops') }}">Book a haircut</a>
                    <a class="btn secondary" href="{{ route('login') }}">I have an account</a>
                </div>
                <p class="small" style="margin-top:12px">No payment online. You pay at the shop.</p>
            </div>
            @if ($shop)
            <div class="card shopcard">
                <span class="badge g">Now booking</span>
                <h3 style="margin-top:10px">{{ $shop->name }}</h3>
                <p class="muted">{{ $shop->area }}</p>
                <p class="small">Open {{ \App\Support\Fmt::time(\App\Support\Fmt::hhmm($shop->open_time)) }} to {{ \App\Support\Fmt::time(\App\Support\Fmt::hhmm($shop->close_time)) }}</p>
                <a class="btn block" style="margin-top:12px" href="{{ route('customer.book.shops') }}">Book here</a>
            </div>
            @endif
        </div></section>

        <section class="lsec"><div class="wrapin">
            <h2 class="up">How it works</h2>
            <div class="steps">
                <div class="card"><span class="stepno">1</span><h3>Choose a style and barber</h3><p class="small muted">Browse the style gallery and pick the barber you trust.</p></div>
                <div class="card"><span class="stepno">2</span><h3>Pick a time</h3><p class="small muted">See free slots that fit your haircut. No double bookings.</p></div>
                <div class="card"><span class="stepno">3</span><h3>Show up and sit down</h3><p class="small muted">Your preferences are saved. You get an email reminder one hour before.</p></div>
            </div>
        </div></section>

        @if ($styles->isNotEmpty())
        <section class="lsec alt"><div class="wrapin">
            <div class="row sp wrap"><h2 class="up">Popular styles</h2><a class="btn secondary sm" href="{{ route('customer.book.shops') }}">Book one of these</a></div>
            <div class="styles-grid">
                @foreach ($styles as $s)
                    <div class="scard"><x-style-art :style="$s"/><div class="b up">{{ $s->name }}</div><div class="tiny muted">{{ $s->category }} &middot; about {{ $s->mins }} min</div></div>
                @endforeach
            </div>
        </div></section>
        @endif

        <section class="lsec"><div class="wrapin">
            <h2 class="up">For barbershop owners</h2>
            <p class="lead" style="max-width:60ch">See today's queue, add walk-ins, manage barbers, hours and prices, and read customer feedback. Every booking shows the customer's preference card.</p>
            <a class="btn secondary" href="{{ route('login') }}" style="margin-top:12px">Owner sign in</a>
        </div></section>
    </main>
    @include('partials.site-footer')
</div>
@endsection
