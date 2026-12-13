@extends('layouts.admin')

@section('title', __('Profile'))
@section('heading', __('Profile'))

@section('content')
    <div class="grid gap-5 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"><div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div></section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"><div class="max-w-xl">@include('profile.partials.update-password-form')</div></section>
    </div>
@endsection
