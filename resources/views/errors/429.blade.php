@extends('layouts.site')

@section('title', 'Твърде много опити | '.config('site.name'))
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <h1 class="text-3xl font-extrabold tracking-tight">Твърде много опити</h1>
            <p class="mt-4 text-lg text-ink-soft">Моля, опитайте след малко.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('contact') }}" class="btn btn-outline">Обратно към формата</a>
                <a href="tel:{{ config('site.phone_href') }}" class="btn btn-brand">Обадете се: {{ config('site.phone') }}</a>
            </div>
        </div>
    </section>
@endsection
