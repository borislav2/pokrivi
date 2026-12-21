@extends('layouts.site')

@section('title', 'Страницата не е намерена | '.config('site.name'))
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="py-20">
        <div class="wrap max-w-2xl text-center">
            <p class="eyebrow justify-center">Грешка 404</p>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Страницата не е намерена</h1>
            <p class="mt-4 text-lg text-muted">Адресът може да е променен или грешен. Върнете се към началото или се обадете директно.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('home') }}" class="btn btn-outline">Към началната страница</a>
                <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="error_404" class="btn btn-brand">Обадете се: {{ config('site.phone') }}</a>
            </div>
        </div>
    </section>
@endsection
