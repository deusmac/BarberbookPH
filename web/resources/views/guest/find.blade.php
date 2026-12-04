@extends('layouts.customer')
@section('title', 'Find my booking - BarberBook PH')
@push('head')<link rel="stylesheet" href="{{ asset('css/customer.css') }}">@endpush
@section('content')
<h2 class="up">Find my booking</h2>
<p class="small muted">Enter the reference from your confirmation (like BB-2026-00012) and the mobile number you booked with.</p>
<form method="post" action="{{ route('guest.find.lookup') }}" class="card col" style="max-width:480px">
    @csrf
    <div><label class="lbl" for="reference">Booking reference</label><input class="input" id="reference" name="reference" value="{{ old('reference') }}" required maxlength="30" autocomplete="off"></div>
    <div><label class="lbl" for="mobile">Mobile number</label><input class="input" id="mobile" name="mobile" type="tel" inputmode="tel" required autocomplete="tel"></div>
    <button class="btn block" type="submit">Find booking</button>
</form>
@endsection
