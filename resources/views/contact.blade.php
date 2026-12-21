@extends('layouts.site')

@section('title', 'Контакти | Покривни услуги в Бургас')
@section('meta_description', 'Свържете се с нас за безплатна консултация и оферта за покривни услуги, веранди, навеси, изолация и улуци в Бургас.')

@php
    // Preselect the service when arriving from a service page (?usluga=slug).
    $prefill = array_key_exists((string) request('usluga'), config('site.services')) ? request('usluga') : null;
@endphp

@section('content')
    <section class="bg-sand px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <p class="eyebrow">Контакти</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-extrabold tracking-tight md:text-5xl">Свържете се с нас</h1>
            <p class="mt-5 max-w-2xl text-lg text-ink-soft">Обадете се или ни пишете – ще ви консултираме и ще направим безплатна оферта.</p>
        </div>
    </section>

    <section class="px-4 py-16 sm:px-6 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <div class="space-y-4">
                <a href="tel:{{ config('site.phone_href') }}" class="group flex items-center gap-5 rounded-2xl bg-brand p-6 text-white transition hover:bg-brand-dark">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white/15 p-3.5">@include('partials.icon', ['name' => 'phone'])</span>
                    <span>
                        <span class="block text-sm font-bold uppercase tracking-[0.15em] text-white/80">Обадете се</span>
                        <span class="mt-1 block text-xl font-extrabold sm:text-2xl">{{ config('site.phone') }}</span>
                    </span>
                </a>

                <a href="mailto:{{ config('site.email') }}" class="flex items-center gap-5 rounded-2xl border border-sand bg-white p-6 transition hover:border-brand">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-soft p-3.5 text-brand">@include('partials.icon', ['name' => 'mail'])</span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold uppercase tracking-[0.15em] text-ink-soft">Имейл</span>
                        <span class="mt-1 block break-all text-base font-extrabold sm:text-lg">{{ config('site.email') }}</span>
                    </span>
                </a>

                <div class="flex items-center gap-5 rounded-2xl border border-sand bg-white p-6">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-soft p-3.5 text-brand">@include('partials.icon', ['name' => 'pin'])</span>
                    <span>
                        <span class="block text-sm font-bold uppercase tracking-[0.15em] text-ink-soft">Район на работа</span>
                        <span class="mt-1 block text-lg font-extrabold">{{ config('site.city') }} и региона</span>
                    </span>
                </div>
            </div>

            @if (config('inquiries.enabled'))
                <x-inquiry-form :service="$prefill" />
            @else
                <div class="rounded-2xl border border-sand bg-white p-6 sm:p-8">
                    <h2 class="text-2xl font-extrabold">Заявете оглед на покрива</h2>
                    <p class="mt-2 text-ink-soft">За безплатен оглед и оферта се обадете или пишете на имейл – ще ви отговорим възможно най-скоро.</p>
                    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <a href="tel:{{ config('site.phone_href') }}" class="btn btn-brand">{{ config('site.phone') }}</a>
                        <a href="mailto:{{ config('site.email') }}" class="btn btn-outline">Пишете ни</a>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
