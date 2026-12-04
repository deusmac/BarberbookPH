@extends('layouts.customer')
@section('title', 'Book a haircut - BarberBook PH')
@push('head')<link rel="stylesheet" href="{{ asset('css/customer.css') }}">@endpush
@section('content')
@include('customer.partials.stepbar', ['cur' => 1])
<h2 class="up">Choose a barbershop</h2>
<p class="small muted">No account needed. You will tell us your name and mobile number in the next step.</p>
<div class="shoplist stag">
    @foreach ($shops as $s)
        @if ($s->isBookable())
            <form method="post" action="{{ route('customer.book.start') }}" class="card col">
                @csrf <input type="hidden" name="shop_id" value="{{ $s->id }}">
                <div class="row sp"><div class="b up" style="font-size:20px">{{ $s->name }}</div>@if ($open[$s->id])<span class="badge g">Open now</span>@else<span class="badge">Closed now</span>@endif</div>
                <div class="small muted">{{ $s->address ?: $s->area }}@if ($s->distance_km) &middot; {{ $s->distance_km }} km away @endif</div>
                <div class="small">Hours: {{ \App\Support\Fmt::time(\App\Support\Fmt::hhmm($s->open_time)) }} to {{ \App\Support\Fmt::time(\App\Support\Fmt::hhmm($s->close_time)) }}</div>
                <button class="btn block" type="submit">Book at this shop</button>
            </form>
        @else
            <div class="card" aria-disabled="true" style="opacity:.75">
                <div class="row sp"><div class="b up">{{ $s->name }}</div><span class="badge">Coming soon</span></div>
                <div class="small muted">{{ $s->area }}</div>
            </div>
        @endif
    @endforeach
</div>
@guest
    <p class="small muted">Have an account? <a href="{{ route('login') }}">Sign in</a> to fill in your details automatically and keep your usual haircut. Already booked? <a href="{{ route('guest.find') }}">Find my booking</a>.</p>
@endguest
@endsection
