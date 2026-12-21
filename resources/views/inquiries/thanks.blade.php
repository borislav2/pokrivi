@extends('layouts.site')

@section('title', 'Благодарим ви | '.config('site.name'))
@section('robots', 'noindex, nofollow')
@section('meta_description', 'Получихме запитването ви.')

@section('content')
    <section class="py-20" data-lead="{{ session('inquiry_lead') ? 1 : 0 }}" data-lead-id="{{ session('inquiry_lead') }}">
        <div class="wrap max-w-2xl text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-tint p-4 text-brand">@include('partials.icon', ['name' => 'check'])</span>
            <h1 class="mt-6 text-4xl font-extrabold tracking-tight">Благодарим ви!</h1>
            <p class="mt-4 text-lg text-muted">Получихме запитването ви и ще се свържем с вас на оставения телефон.</p>
            <p class="mt-6 text-muted">Ако случаят е спешен, обадете се директно:</p>
            <a href="tel:{{ config('site.phone_href') }}" class="btn btn-brand mt-3">{{ config('site.phone') }}</a>
            <p class="mt-8"><a href="{{ route('home') }}" class="font-extrabold text-brand underline">Към началната страница</a></p>
        </div>
    </section>
@endsection
