@extends('layouts.customer')
@section('title', 'Booking '.$b->reference.' - BarberBook PH')
@push('head')<link rel="stylesheet" href="{{ asset('css/customer.css') }}">@endpush
@section('content')
@php($when = \App\Support\Fmt::dateShort($b->date).', '.$b->timeLabel())
@php($cancelled = $b->status === 'cancelled')
<div class="col">
    @if (session('just_booked'))
        <h2 class="up" style="text-align:center">Your slot is reserved</h2>
        <div class="notice">Save this page. This link is the only way to change or cancel your booking{{ $b->contactEmail() ? '. We also sent the details to '.$b->contactEmail() : '' }}. Anyone with the link can manage the booking, so keep it private.</div>
    @else
        <h2 class="up">Your booking</h2>
    @endif
    <div class="ticket">
        <div class="tp row sp"><span class="b up">Booking no.</span><span class="b">{{ $b->reference }}</span></div>
        <div class="cu-thumb-row" style="padding:12px 14px">
            @if ($b->style)<div style="width:72px;flex:none"><x-style-art :style="$b->style"/></div>@endif
            <div class="grow"><div class="b up">{{ $b->style?->name ?? $b->service->name }}</div><div class="small">{{ $b->shop->name }}</div>
                <div class="small">with {{ $b->barber->name }}</div><div class="b" style="margin-top:4px">{{ $when }}</div>
                <div class="small">For {{ $b->customerName() }} &middot; {{ \App\Support\Fmt::money($b->price) }} at the shop</div>
                <span class="st-pill st-{{ $b->status }}" style="margin-top:6px">{{ $b->statusLabel() }}</span></div>
        </div>
    </div>
    @if (! $b->contactEmail() && session('just_booked'))
        <p class="small">Bookmark this page, or use "Find my booking" later with your reference <b>{{ $b->reference }}</b> and your mobile number.</p>
    @endif
    @if ($b->isUpcoming())
        <a class="btn block" href="{{ route('guest.booking.ics', $b->manage_token) }}">Add to my calendar</a>
        <a class="btn secondary block" href="{{ route('guest.booking.reschedule', $b->manage_token) }}">Change the time</a>
        <form method="post" action="{{ route('guest.booking.cancel', $b->manage_token) }}" class="card col" data-confirm="Tap again to confirm">
            @csrf
            <label class="lbl" for="reason">Need to cancel? Tell us why</label>
            <select class="input" id="reason" name="reason" required>
                <option value="">Choose a reason</option>
                @foreach ($reasons as $r)<option>{{ $r }}</option>@endforeach
            </select>
            <button class="btn secondary" type="submit">Cancel booking</button>
        </form>
    @elseif ($cancelled)
        <div class="card soft">This booking was cancelled. <a href="{{ route('customer.book.shops') }}">Book a new time</a>.</div>
    @endif
    <a class="btn secondary block" href="{{ route('customer.book.shops') }}">Book another haircut</a>
</div>
@endsection
