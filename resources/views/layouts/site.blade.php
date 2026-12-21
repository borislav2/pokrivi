<!DOCTYPE html>
<html lang="bg">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="@yield('robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">
        <meta name="description" content="@yield('meta_description', 'Професионални покривни услуги в Бургас – смяна на керемиди, метални покриви, хидроизолация, веранди, навеси и улуци. Оглед на място и индивидуална оферта.')">
        <meta name="theme-color" content="#10233f">
        <meta property="og:title" content="@yield('title', 'Покривни услуги Бургас')">
        <meta property="og:description" content="@yield('meta_description', 'Професионални покривни услуги в Бургас – смяна на керемиди, метални покриви, хидроизолация, веранди, навеси и улуци.')">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="bg_BG">
        <meta property="og:site_name" content="{{ config('site.name') }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="@yield('og_image', asset('images/og-default.jpg'))">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
        <title>@yield('title', 'Покривни услуги Бургас')</title>

        <link rel="preload" href="{{ asset('fonts/manrope-cyrillic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/manrope-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        @stack('preload')

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                @import 'tailwindcss';
            </style>
        @endif

        <script type="application/ld+json">{!! $jsonLd !!}</script>
        @stack('head')
    </head>
    <body class="pb-[4.5rem] md:pb-0" data-page="@yield('track_page', request()->path() === '/' ? 'home' : request()->path())" data-service="@yield('track_service', '')">
        @php
            $services = config('site.services');
            $nav = [
                ['Начало', route('home'), request()->routeIs('home')],
                ['Наши обекти', route('gallery'), request()->routeIs('gallery')],
                ['За нас', route('about'), request()->routeIs('about')],
                ['Контакти', route('contact'), request()->routeIs('contact')],
            ];
            $servicesActive = request()->routeIs('services', 'service');
            $inquiryUrl = route('contact').'#inquiry';
        @endphp

        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Към съдържанието</a>

        <header class="sticky top-0 z-50 border-b border-line bg-white">
            <div class="wrap flex h-16 items-center justify-between gap-3 lg:h-[4.5rem]">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="ПОКРИВИ БУРГАС – начало">
                    <img src="{{ asset('images/logo-mark.svg') }}" alt="" width="62" height="32" class="h-8 w-auto lg:h-9">
                    <span class="text-[13px] font-extrabold uppercase leading-[1.05] tracking-[0.08em] text-navy sm:text-sm lg:text-base">Покриви<br class="sm:hidden"> <span class="sm:ml-0">Бургас</span></span>
                </a>

                <nav class="hidden items-center gap-1 lg:flex" aria-label="Основна навигация">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="rounded-md px-3.5 py-2 text-[15px] font-bold transition hover:text-brand {{ request()->routeIs('home') ? 'text-brand' : 'text-navy' }}">Начало</a>

                    <div class="relative" data-dropdown>
                        <button type="button" class="flex items-center gap-1 rounded-md px-3.5 py-2 text-[15px] font-bold transition hover:text-brand {{ $servicesActive ? 'text-brand' : 'text-navy' }}" aria-expanded="false" aria-controls="services-menu" data-dropdown-toggle>
                            Услуги
                            @include('partials.icon', ['name' => 'chevron', 'class' => 'h-4 w-4'])
                        </button>
                        <div id="services-menu" class="absolute left-0 top-full z-50 hidden w-72 pt-2" data-dropdown-panel>
                            <ul class="rounded-xl border border-line bg-white p-2 shadow-lift">
                                @foreach ($services as $slug => $s)
                                    <li><a href="{{ route('service', $slug) }}" class="block rounded-md px-3 py-2.5 text-sm font-bold text-navy transition hover:bg-soft hover:text-brand">{{ $s['card_title'] ?? $s['title'] }}</a></li>
                                @endforeach
                                <li class="mt-1 border-t border-line pt-1"><a href="{{ route('services') }}" class="block rounded-md px-3 py-2.5 text-sm font-extrabold text-brand transition hover:bg-soft">Всички услуги</a></li>
                            </ul>
                        </div>
                    </div>

                    @foreach (array_slice($nav, 1) as [$label, $href, $active])
                        <a href="{{ $href }}" @if ($active) aria-current="page" @endif class="rounded-md px-3.5 py-2 text-[15px] font-bold transition hover:text-brand {{ $active ? 'text-brand' : 'text-navy' }}">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="header" class="btn btn-brand hidden !px-4 !py-2.5 text-[15px] sm:inline-flex">
                        @include('partials.icon', ['name' => 'phone', 'class' => 'h-[18px] w-[18px]'])
                        {{ config('site.phone') }}
                    </a>
                    <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="header_mobile" class="btn btn-brand !h-11 !w-11 !p-0 sm:hidden" aria-label="Обадете се: {{ config('site.phone') }}">
                        @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                    </a>
                    <button id="menu-btn" type="button" class="flex h-11 w-11 items-center justify-center rounded-lg border border-line text-navy lg:hidden" aria-label="Отвори менюто" aria-expanded="false" aria-controls="mobile-menu">
                        @include('partials.icon', ['name' => 'menu', 'class' => 'h-6 w-6'])
                    </button>
                </div>
            </div>

            <div id="mobile-menu" class="hidden max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-line bg-white lg:hidden">
                <nav class="wrap flex flex-col py-2" aria-label="Мобилна навигация">
                    <a href="{{ route('home') }}" class="border-b border-line py-3.5 text-base font-bold {{ request()->routeIs('home') ? 'text-brand' : 'text-navy' }}">Начало</a>
                    <details class="border-b border-line" @if ($servicesActive) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between py-3.5 text-base font-bold {{ $servicesActive ? 'text-brand' : 'text-navy' }}">Услуги @include('partials.icon', ['name' => 'chevron', 'class' => 'h-5 w-5'])</summary>
                        <ul class="pb-3 pl-3">
                            @foreach ($services as $slug => $s)
                                <li><a href="{{ route('service', $slug) }}" class="block py-2.5 text-[15px] font-semibold text-muted">{{ $s['card_title'] ?? $s['title'] }}</a></li>
                            @endforeach
                            <li><a href="{{ route('services') }}" class="block py-2.5 text-[15px] font-extrabold text-brand">Всички услуги</a></li>
                        </ul>
                    </details>
                    @foreach (array_slice($nav, 1) as [$label, $href, $active])
                        <a href="{{ $href }}" class="border-b border-line py-3.5 text-base font-bold {{ $active ? 'text-brand' : 'text-navy' }}">{{ $label }}</a>
                    @endforeach
                    <a href="{{ $inquiryUrl }}" data-track="quote_click" data-pos="mobile_menu" class="btn btn-navy my-4">{{ \App\Support\Claims::inspectionCta() }}</a>
                </nav>
            </div>
        </header>

        <main id="main">
            @yield('content')
        </main>

        <footer class="bg-navy-dark text-slate-300">
            <div class="wrap grid gap-10 py-14 lg:grid-cols-[1.4fr_1fr_1fr] lg:py-16">
                <div>
                    <a href="{{ route('home') }}" class="mb-5 inline-flex items-center gap-3" aria-label="ПОКРИВИ БУРГАС – начало">
                        <img src="{{ asset('images/logo-mark-light.svg') }}" alt="" width="77" height="40" loading="lazy" class="h-10 w-auto">
                        <span class="text-lg font-extrabold uppercase tracking-[0.08em] text-white">Покриви Бургас</span>
                    </a>
                    <p class="max-w-md leading-relaxed text-slate-400">Ремонт и изграждане на покриви в Бургас и региона. Оглед и индивидуална оферта за вашия обект.</p>
                    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="footer" class="btn btn-brand">
                            @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                            {{ config('site.phone') }}
                        </a>
                        <a href="{{ $inquiryUrl }}" data-track="quote_click" data-pos="footer" class="btn btn-outline-light">Заявете оглед</a>
                    </div>
                </div>

                <div>
                    <h2 class="mb-5 text-sm font-extrabold uppercase tracking-[0.16em] text-white">Услуги</h2>
                    <ul class="space-y-3">
                        @foreach ($services as $slug => $s)
                            <li><a href="{{ route('service', $slug) }}" class="transition hover:text-white">{{ $s['title'] }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <h2 class="mb-5 text-sm font-extrabold uppercase tracking-[0.16em] text-white">Контакти</h2>
                    <ul class="space-y-4">
                        <li class="flex items-center gap-3">
                            @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5 shrink-0 text-[#e0533c]'])
                            <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="footer_list" class="transition hover:text-white">{{ config('site.phone') }}</a>
                        </li>
                        <li class="flex items-center gap-3">
                            @include('partials.icon', ['name' => 'mail', 'class' => 'h-5 w-5 shrink-0 text-[#e0533c]'])
                            <a href="mailto:{{ config('site.email') }}" class="break-all transition hover:text-white">{{ config('site.email') }}</a>
                        </li>
                        <li class="flex items-center gap-3">
                            @include('partials.icon', ['name' => 'pin', 'class' => 'h-5 w-5 shrink-0 text-[#e0533c]'])
                            <span>{{ config('site.city') }} и региона</span>
                        </li>
                    </ul>
                    <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                        <li><a href="{{ route('gallery') }}" class="transition hover:text-white">Наши обекти</a></li>
                        <li><a href="{{ route('about') }}" class="transition hover:text-white">За нас</a></li>
                        <li><a href="{{ route('contact') }}" class="transition hover:text-white">Контакти</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/10">
                <div class="wrap flex flex-col items-center justify-between gap-2 py-6 text-sm text-slate-400 md:flex-row">
                    <p>© {{ date('Y') }} {{ config('site.name') }}. Всички права запазени.</p>
                    <nav class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1" aria-label="Правна информация">
                        <a href="{{ route('privacy') }}" class="font-bold text-slate-200 underline underline-offset-4 transition hover:text-white">Поверителност</a>
                        <a href="{{ route('cookies') }}" class="font-bold text-slate-200 underline underline-offset-4 transition hover:text-white">Бисквитки</a>
                    @if (config('analytics.gtm_id') || config('analytics.ga4_id'))
                        <button type="button" data-consent="open" class="font-bold text-slate-200 underline underline-offset-4 transition hover:text-white">Настройки за бисквитки</button>
                    @endif
                    </nav>
                    <p>Сайтът е изработен от <a href="https://creatiumlab.com" target="_blank" rel="noopener" class="font-bold text-slate-200 underline decoration-[#e0533c] underline-offset-4 transition hover:text-white">Creatiumlab</a></p>
                </div>
            </div>
        </footer>

        <div class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-2 gap-2 border-t border-line bg-white p-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] md:hidden">
            <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="mobile_bar" class="btn btn-brand !py-3">
                @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                Обади се
            </a>
            <a href="{{ $inquiryUrl }}" data-track="quote_click" data-pos="mobile_bar" class="btn btn-navy !py-3">Заяви оглед</a>
        </div>

        <dialog id="lightbox" class="lightbox" aria-label="Преглед на снимка">
            <div id="lightbox-stage" class="relative flex h-full w-full items-center justify-center p-4 sm:p-10">
                <img id="lightbox-img" alt="" class="max-h-full max-w-full rounded-lg object-contain">
                <button type="button" data-lb="close" class="absolute right-3 top-3 rounded-full bg-white/15 p-3 text-white transition hover:bg-white/25" aria-label="Затвори">
                    @include('partials.icon', ['name' => 'close', 'class' => 'h-6 w-6'])
                </button>
                <button type="button" data-lb="prev" class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-white/15 p-3 text-white transition hover:bg-white/25 sm:left-5" aria-label="Предишна снимка">
                    @include('partials.icon', ['name' => 'prev', 'class' => 'h-6 w-6'])
                </button>
                <button type="button" data-lb="next" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-white/15 p-3 text-white transition hover:bg-white/25 sm:right-5" aria-label="Следваща снимка">
                    @include('partials.icon', ['name' => 'next', 'class' => 'h-6 w-6'])
                </button>
                <p id="lightbox-count" class="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-black/40 px-3 py-1 text-sm font-bold text-white"></p>
            </div>
        </dialog>

        @include('partials.consent')
        @stack('scripts')
    </body>
</html>
