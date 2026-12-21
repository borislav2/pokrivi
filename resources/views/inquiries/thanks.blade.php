@extends('layouts.site')

@section('title', 'Благодарим ви | '.config('site.name'))
@section('robots', 'noindex, nofollow')
@section('meta_description', 'Получихме запитването ви.')

@section('content')
    <section class="px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-soft p-4 text-brand">@include('partials.icon', ['name' => 'check'])</span>
            <h1 class="mt-6 text-4xl font-extrabold tracking-tight">Благодарим ви!</h1>
            <p class="mt-4 text-lg text-ink-soft">Получихме запитването ви и ще се свържем с вас на оставения телефон.</p>
            <p class="mt-6 text-ink-soft">Ако случаят е спешен, обадете се директно:</p>
            <a href="tel:{{ config('site.phone_href') }}" class="btn btn-brand mt-3">{{ config('site.phone') }}</a>
            <p class="mt-8"><a href="{{ route('home') }}" class="font-extrabold text-brand underline">Към началната страница</a></p>
        </div>
    </section>
@endsection
