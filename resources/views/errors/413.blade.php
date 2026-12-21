@extends('layouts.site')

@section('title', 'Файловете са твърде големи | '.config('site.name'))
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <h1 class="text-3xl font-extrabold tracking-tight">Файловете са твърде големи</h1>
            <p class="mt-4 text-lg text-ink-soft">Общият размер на снимките надвишава допустимия. Опитайте с по-малко или по-малки снимки.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('contact') }}" class="btn btn-outline">Обратно към формата</a>
                <a href="tel:{{ config('site.phone_href') }}" class="btn btn-brand">Обадете се: {{ config('site.phone') }}</a>
            </div>
        </div>
    </section>
@endsection
