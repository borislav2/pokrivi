@extends('layouts.site')

@section('title', 'Страницата е изтекла | '.config('site.name'))
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="py-20">
        <div class="wrap max-w-2xl text-center">
            <h1 class="text-3xl font-extrabold tracking-tight">Страницата е изтекла</h1>
            <p class="mt-4 text-lg text-muted">Формата стои отворена твърде дълго. Презаредете страницата и опитайте отново.</p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('contact') }}" class="btn btn-outline">Обратно към формата</a>
                <a href="tel:{{ config('site.phone_href') }}" class="btn btn-brand">Обадете се: {{ config('site.phone') }}</a>
            </div>
        </div>
    </section>
@endsection
