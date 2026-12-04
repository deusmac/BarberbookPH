@extends('layouts.owner')
@section('title', 'Settings - BarberBook PH')
@section('content')
<h2 class="up">Settings</h2>
<form class="card col" method="post" action="{{ route('owner.settings.update') }}" style="max-width:560px">
    @csrf @method('PUT')
    @include('partials.theme-picker')
    <button class="btn" type="submit">Save</button>
</form>
@endsection
