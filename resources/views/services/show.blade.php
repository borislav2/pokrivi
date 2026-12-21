@extends('layouts.site')

@section('title', $service['title'] . ' | Покривни услуги в Бургас')
@section('meta_description', $service['short_description'])
@section('og_image', asset('images/'.$service['cover'].'.jpg'))
@section('track_service', $slug)

@php($photos = array_keys(config('gallery.'.$service['gallery'].'.images')))

@section('content')
    <section class="bg-navy-dark text-white">
        <div class="wrap py-10 md:py-14">
            <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm font-bold text-slate-300" aria-label="Пътека">
                <a href="{{ route('home') }}" class="hover:text-white">Начало</a><span aria-hidden="true">/</span>
                <a href="{{ route('services') }}" class="hover:text-white">Услуги</a><span aria-hidden="true">/</span>
                <span class="text-white">{{ $service['title'] }}</span>
            </nav>
            <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-12">
                <div>
                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-white/10 p-2.5 text-[#ff8a73]">@include('partials.icon', ['name' => $service['icon']])</span>
                    <h1 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl md:text-5xl">{{ $service['title'] }}</h1>
                    <p class="mt-5 text-lg leading-relaxed text-slate-200">{{ $service['description'] }}</p>
                    <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                        <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="service_hero" class="btn btn-brand btn-lg">
                            @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                            {{ config('site.phone') }}
                        </a>
                        <a href="{{ route('contact', ['usluga' => $slug]) }}#inquiry" data-track="quote_click" data-pos="service_hero" class="btn btn-outline-light btn-lg">Заявете оглед</a>
                    </div>
                </div>
                <div class="overflow-hidden rounded-xl bg-navy shadow-lift">
                    @include('partials.photo', ['key' => $service['cover'], 'alt' => $service['title'].' – Бургас', 'priority' => true, 'sizes' => '(min-width: 1024px) 50vw, 100vw', 'class' => 'aspect-[4/3] w-full object-cover'])
                </div>
            </div>
        </div>
        <div class="h-1.5 bg-brand"></div>
    </section>

    <section class="py-14 md:py-20">
        <div class="wrap grid gap-6 lg:grid-cols-2">
            <div class="card p-7 md:p-8">
                <h2 class="text-2xl font-extrabold">Какво включва услугата</h2>
                <ul class="mt-6 space-y-4">
                    @foreach ($service['features'] as $feature)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand p-1 text-white">@include('partials.icon', ['name' => 'check'])</span>
                            <span class="text-muted">{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="rounded-xl bg-navy p-7 text-white md:p-8">
                <h2 class="text-2xl font-extrabold">Предимства</h2>
                <ul class="mt-6 space-y-4">
                    @foreach ($service['benefits'] as $benefit)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white p-1 text-brand">@include('partials.icon', ['name' => 'check'])</span>
                            <span class="text-slate-200">{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="bg-soft py-14 md:py-20">
        <div class="wrap">
            <h2 class="section-heading">Снимки от наши обекти</h2>
            <div class="mt-8 columns-2 gap-3 md:columns-3 md:gap-4">
                @foreach ($photos as $key)
                    <a href="{{ asset('images/'.$key.'.jpg') }}" data-lightbox="service" data-alt="{{ $service['title'] }} – Бургас" class="photo-card mb-3 block break-inside-avoid overflow-hidden rounded-xl bg-white md:mb-4">
                        @include('partials.photo', ['key' => $key, 'alt' => $service['title'].' – Бургас', 'class' => 'h-auto w-full'])
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-14">
        <div class="wrap">
            <h2 class="text-2xl font-extrabold">Други услуги</h2>
            <div class="mt-6 flex flex-wrap gap-3">
                @foreach ($services as $otherSlug => $other)
                    @continue($otherSlug === $slug)
                    <a href="{{ route('service', $otherSlug) }}" class="rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-bold transition hover:border-brand hover:text-brand">{{ $other['card_title'] ?? $other['title'] }}</a>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.cta', ['title' => 'Нека огледаме вашия покрив', 'contactUrl' => route('contact', ['usluga' => $slug]).'#inquiry', 'photo' => $service['cover']])
@endsection
