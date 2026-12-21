@extends('layouts.site')

@section('title', 'Ремонт на покриви в Бургас | '.(\App\Support\Claims::on('free_inspection') ? 'Безплатен оглед и оферта – ' : '').'Покриви Бургас')
@section('meta_description', 'Ремонт на покриви в Бургас и региона: смяна на керемиди, хидроизолация, метални покриви, улуци, конструкции и веранди. Обадете се за '.(\App\Support\Claims::on('free_inspection') ? 'безплатен ' : '').'оглед и индивидуална оферта.')

@php
    $services = config('site.services');
    $featured = ['obekti-01', 'keremidi-03', 'verandi-05', 'obekti-04', 'metalni-03'];
    $heroSrcset = collect(config('images.hero')[2])->map(fn ($w) => asset("images/w/hero-$w.webp")." {$w}w")->implode(', ');
@endphp

@push('preload')
    <link rel="preload" as="image" type="image/webp" imagesrcset="{{ $heroSrcset }}" imagesizes="(min-width: 1024px) 55vw, 100vw" fetchpriority="high">
@endpush

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-navy-dark text-white">
        <div class="relative lg:grid lg:grid-cols-[1fr_1.12fr]">
            <div class="wrap relative z-10 py-10 sm:py-14 lg:mx-0 lg:ml-auto lg:w-full lg:max-w-[40rem] lg:py-24 lg:pl-8 lg:pr-12">
                <p class="eyebrow eyebrow-light text-[11px] sm:text-xs">Покривни услуги • Бургас и региона</p>
                <h1 class="mt-4 text-[2.1rem] font-extrabold leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.4rem]">Ремонт на покриви<br>в Бургас</h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-200 sm:text-lg">От отстраняване на течове и смяна на керемиди до цялостно изграждане на нов покрив. Получете оглед и индивидуална оферта за вашия обект.</p>

                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="hero" class="btn btn-brand btn-lg">
                        @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                        {{ config('site.phone') }}
                    </a>
                    <a href="{{ route('contact') }}#inquiry" data-track="quote_click" data-pos="hero" class="btn btn-outline-light btn-lg">{{ \App\Support\Claims::inspectionCta() }}</a>
                </div>

                <ul class="mt-8 grid gap-3 text-sm font-bold text-slate-100 sm:grid-cols-3 sm:gap-4">
                    @foreach ([['pin', 'Бургас и региона'], ['check', \App\Support\Claims::on('free_inspection') ? 'Безплатен оглед' : 'Оглед на място'], ['shield', \App\Support\Claims::on('warranty') ? 'Гаранция за работата' : 'Индивидуална оферта']] as [$ic, $t])
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-white/10 p-1.5 text-[#ff8a73]">@include('partials.icon', ['name' => $ic])</span>
                            {{ $t }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative min-h-[15rem] lg:min-h-0">
                <div class="hero-red absolute inset-0 bg-brand"></div>
                <div class="hero-photo absolute inset-0 overflow-hidden bg-navy">
                    @include('partials.photo', ['key' => 'hero', 'alt' => 'Покрив с нови керемиди – завършен обект в Бургас', 'priority' => true, 'sizes' => '(min-width: 1024px) 55vw, 100vw', 'class' => 'absolute inset-0 h-full w-full object-cover'])
                </div>
            </div>
        </div>
    </section>

    {{-- Trust bar: claims carried over from the previous site, pending owner confirmation --}}
    <section class="border-b border-line bg-white" aria-label="Накратко за нас">
        <ul class="wrap grid grid-cols-2 gap-y-5 py-6 lg:grid-cols-4">
            @foreach (\App\Support\Claims::trust() as $item)
                <li class="px-2 text-center lg:border-l lg:border-line lg:first:border-l-0">
                    <span class="block text-2xl font-extrabold text-navy sm:text-3xl">{{ $item['value'] }}</span>
                    <span class="mt-0.5 block text-sm font-semibold text-muted">{{ $item['label'] }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Services --}}
    <section class="py-16 md:py-24">
        <div class="wrap">
            <div class="max-w-2xl">
                <p class="eyebrow">Услуги</p>
                <h2 class="section-heading mt-3">Решения за всеки покрив</h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">Ремонт, подмяна или изграждане от нулата – изберете какво ви трябва или се обадете и ще ви посъветваме.</p>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (config('site.home_services') as $slug)
                    @php($s = $services[$slug])
                    <a href="{{ route('service', $slug) }}" class="photo-card group card flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lift">
                        <div class="aspect-[4/3] overflow-hidden bg-soft">
                            @include('partials.photo', ['key' => $s['cover'], 'alt' => ($s['card_title'] ?? $s['title']).' – Бургас', 'sizes' => '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw'])
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <h3 class="text-lg font-extrabold leading-snug">{{ $s['card_title'] ?? $s['title'] }}</h3>
                            <p class="mt-2 flex-1 text-[15px] leading-relaxed text-muted">{{ $s['card_text'] ?? $s['short_description'] }}</p>
                            <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-extrabold text-brand">
                                Научете повече
                                @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4 transition group-hover:translate-x-1'])
                            </span>
                        </div>
                    </a>
                @endforeach

                <div class="flex flex-col justify-center rounded-xl bg-navy p-6 text-white">
                    <h3 class="text-lg font-extrabold">Не сте сигурни от какво имате нужда?</h3>
                    <p class="mt-2 text-[15px] leading-relaxed text-slate-200">Обадете се – ще ви насочим и ще организираме оглед.</p>
                    <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="services_card" class="btn btn-brand mt-5">
                        @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                        {{ config('site.phone') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Our work --}}
    <section class="bg-soft py-16 md:py-24">
        <div class="wrap">
            <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
                <div class="max-w-2xl">
                    <p class="eyebrow">Наши обекти</p>
                    <h2 class="section-heading mt-3">Вижте нашата работа</h2>
                    <p class="mt-4 text-lg leading-relaxed text-muted">Снимки от реални обекти, изпълнени от нашия екип.</p>
                </div>
                <a href="{{ route('gallery') }}" class="btn btn-outline self-start md:self-auto">Вижте всички обекти</a>
            </div>

            <div class="mt-10 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                @foreach ($featured as $i => $key)
                    <a href="{{ asset('images/'.$key.'.jpg') }}" data-lightbox="home" data-alt="Завършен обект – Бургас" class="photo-card relative block overflow-hidden rounded-xl bg-white {{ $i === 0 ? 'col-span-2 row-span-2 aspect-[4/3] md:aspect-auto' : 'aspect-[4/3]' }}">
                        @include('partials.photo', ['key' => $key, 'alt' => 'Завършен обект – покрив в Бургас', 'sizes' => $i === 0 ? '(min-width: 768px) 50vw, 100vw' : '(min-width: 768px) 25vw, 50vw'])
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Problems --}}
    <section class="py-16 md:py-24">
        <div class="wrap">
            <div class="max-w-2xl">
                <p class="eyebrow">Чести проблеми</p>
                <h2 class="section-heading mt-3">Имате проблем с покрива?</h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">Ако разпознавате някой от тези проблеми, огледът ще покаже причината и подходящото решение.</p>
            </div>

            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (config('site.problems') as $p)
                    <a href="{{ route('service', $p['service']) }}" class="group card flex items-center gap-4 p-5 transition hover:border-brand">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-brand-tint p-3 text-brand">@include('partials.icon', ['name' => $p['icon']])</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-extrabold leading-snug">{{ $p['title'] }}</span>
                            <span class="mt-0.5 block text-sm font-semibold text-muted">{{ $services[$p['service']]['card_title'] ?? $services[$p['service']]['title'] }}</span>
                        </span>
                        @include('partials.icon', ['name' => 'arrow', 'class' => 'h-5 w-5 shrink-0 text-brand transition group-hover:translate-x-1'])
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="problems" class="btn btn-brand btn-lg">
                    @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                    Обадете се за консултация
                </a>
            </div>
        </div>
    </section>

    {{-- Process --}}
    <section class="bg-navy py-16 text-white md:py-24">
        <div class="wrap">
            <div class="max-w-2xl">
                <p class="eyebrow eyebrow-light">Как работим</p>
                <h2 class="section-heading mt-3 text-white">От обаждането до готовия покрив</h2>
            </div>
            <ol class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (\App\Support\Claims::process() as $i => $step)
                    <li class="rounded-xl border border-white/15 bg-white/5 p-6">
                        <div class="flex items-center justify-between">
                            <span class="text-3xl font-extrabold text-[#ff8a73]">{{ sprintf('%02d', $i + 1) }}</span>
                            <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-white/10 p-2.5 text-white">@include('partials.icon', ['name' => $step['icon']])</span>
                        </div>
                        <h3 class="mt-4 text-lg font-extrabold leading-snug">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-slate-300">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Areas --}}
    <section class="py-16 md:py-24">
        <div class="wrap grid items-start gap-10 lg:grid-cols-[1fr_1.2fr]">
            <div>
                <p class="eyebrow">Район на работа</p>
                <h2 class="section-heading mt-3">Ремонт на покриви в Бургас и региона</h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">Работим в Бургас и в населените места около него. Ако вашето не е в списъка, обадете се и ще проверим.</p>
            </div>
            <ul class="flex flex-wrap gap-2.5">
                @foreach (config('site.areas') as $area)
                    <li class="inline-flex items-center gap-2 rounded-lg border border-line bg-soft px-4 py-2.5 font-bold text-navy">
                        @include('partials.icon', ['name' => 'pin', 'class' => 'h-4 w-4 text-brand'])
                        {{ $area }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="bg-soft py-16 md:py-24">
        <div class="wrap grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
            <div>
                <p class="eyebrow">Въпроси</p>
                <h2 class="section-heading mt-3">Често задавани въпроси</h2>
                <p class="mt-4 text-lg leading-relaxed text-muted">Не откривате отговор? Обадете се на <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="faq" class="font-extrabold text-brand underline">{{ config('site.phone') }}</a>.</p>
            </div>
            @include('partials.faq')
        </div>
    </section>

    @include('partials.cta')
@endsection
