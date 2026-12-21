@extends('layouts.site')

@section('title', 'Покривни услуги в Бургас – ремонт, керемиди, хидроизолация | Покриви Бургас')
@section('meta_description', 'Смяна на керемиди, метални покриви, хидроизолация, конструкции, улуци, веранди, навеси и беседки в Бургас. Оглед и индивидуална оферта за вашия обект.')

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'Услуги', 'heading' => 'Покривни услуги в Бургас', 'lead' => 'Изберете услуга, за да видите какво включва и снимки от наши обекти. Огледът и офертата се правят за конкретния ви обект.', 'crumbs' => [['Начало', route('home')], ['Услуги', null]]])

    <section class="py-14 md:py-20">
        <div class="wrap grid gap-6">
            @foreach ($services as $slug => $service)
                <a href="{{ route('service', $slug) }}" class="photo-card group card grid overflow-hidden transition hover:shadow-lift md:grid-cols-[0.85fr_1.15fr]">
                    <div class="relative aspect-[4/3] overflow-hidden bg-soft md:aspect-auto md:min-h-[17rem] {{ $loop->even ? 'md:order-2' : '' }}">
                        @include('partials.photo', ['key' => $service['cover'], 'alt' => $service['title'].' – Бургас', 'sizes' => '(min-width: 768px) 40vw, 100vw', 'class' => 'absolute inset-0 h-full w-full object-cover'])
                    </div>
                    <div class="flex flex-col justify-center p-6 md:p-10">
                        <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-brand-tint p-2.5 text-brand">@include('partials.icon', ['name' => $service['icon']])</span>
                        <h2 class="mt-4 text-2xl font-extrabold">{{ $service['title'] }}</h2>
                        <p class="mt-3 leading-relaxed text-muted">{{ $service['short_description'] }}</p>
                        <span class="mt-5 inline-flex items-center gap-1.5 font-extrabold text-brand">
                            Виж подробности
                            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-5 w-5 transition group-hover:translate-x-1'])
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    @include('partials.cta')
@endsection
