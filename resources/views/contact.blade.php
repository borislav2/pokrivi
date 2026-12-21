@extends('layouts.site')

@section('title', 'Контакти и заявка за оглед | Покриви Бургас')
@section('meta_description', 'Обадете се на 087 918 9217 или заявете безплатен оглед на покрива си в Бургас и региона. Изпратете снимки и получете индивидуална оферта.')

@php
    // Preselect the service when arriving from a service page (?usluga=slug).
    $prefill = array_key_exists((string) request('usluga'), config('site.services')) ? request('usluga') : null;
@endphp

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'Контакти', 'heading' => 'Свържете се с нас', 'lead' => 'Обадете се или заявете безплатен оглед – ще се свържем с вас и ще обсъдим решението за вашия обект.', 'crumbs' => [['Начало', route('home')], ['Контакти', null]]])

    <section class="py-12 md:py-16">
        <div class="wrap grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <div class="space-y-4">
                <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="contact" class="group flex items-center gap-5 rounded-xl bg-brand p-6 text-white transition hover:bg-brand-dark">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-white/15 p-3.5">@include('partials.icon', ['name' => 'phone'])</span>
                    <span>
                        <span class="block text-sm font-bold uppercase tracking-[0.14em] text-white/85">Обадете се</span>
                        <span class="mt-1 block text-2xl font-extrabold">{{ config('site.phone') }}</span>
                    </span>
                </a>

                <a href="mailto:{{ config('site.email') }}" class="card flex items-center gap-5 p-6 transition hover:border-brand">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-brand-tint p-3.5 text-brand">@include('partials.icon', ['name' => 'mail'])</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold uppercase tracking-[0.14em] text-muted">Имейл</span>
                        <span class="mt-1 block break-all text-base font-extrabold sm:text-lg">{{ config('site.email') }}</span>
                    </span>
                </a>

                <div class="card flex items-center gap-5 p-6">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-brand-tint p-3.5 text-brand">@include('partials.icon', ['name' => 'pin'])</span>
                    <span>
                        <span class="block text-sm font-bold uppercase tracking-[0.14em] text-muted">Район на работа</span>
                        <span class="mt-1 block text-lg font-extrabold">{{ config('site.city') }} и региона</span>
                    </span>
                </div>
            </div>

            @if (config('inquiries.enabled'))
                <x-inquiry-form :service="$prefill" />
            @else
                <div class="card p-6 sm:p-8" id="inquiry">
                    <h2 class="text-2xl font-extrabold">Заявете оглед на покрива</h2>
                    <p class="mt-2 text-muted">За безплатен оглед и оферта се обадете или пишете на имейл – ще ви отговорим възможно най-скоро.</p>
                    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="contact_form" class="btn btn-brand">{{ config('site.phone') }}</a>
                        <a href="mailto:{{ config('site.email') }}" class="btn btn-outline">Пишете ни</a>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
