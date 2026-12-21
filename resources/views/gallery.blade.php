@extends('layouts.site')

@section('title', 'Галерия – снимки от покриви и обекти | Покриви Бургас')
@section('meta_description', 'Снимки от наши обекти в Бургас: керемидени и метални покриви, хидроизолация, конструкции, веранди, навеси, беседки и улуци.')

@php
    $categories = config('gallery');
    $all = [];
    foreach ($categories as $catKey => $cat) {
        foreach (array_keys($cat['images']) as $key) {
            $all[] = ['key' => $key, 'cat' => $catKey, 'label' => $cat['label']];
        }
    }
@endphp

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'Наши обекти', 'heading' => 'Вижте нашата работа', 'lead' => 'Покриви, конструкции, веранди и навеси, изпълнени от нашия екип в Бургас и региона.', 'crumbs' => [['Начало', route('home')], ['Наши обекти', null]]])

    <section class="py-12 md:py-16">
        <div class="wrap">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Филтър по категория" id="gallery-filters">
                <button type="button" data-filter="all" aria-pressed="true" class="filter-chip rounded-lg border border-line bg-white px-4 py-2 text-sm font-bold transition hover:border-brand aria-pressed:border-navy aria-pressed:bg-navy aria-pressed:text-white">Всички <span class="opacity-70">({{ count($all) }})</span></button>
                @foreach ($categories as $catKey => $cat)
                    <button type="button" data-filter="{{ $catKey }}" aria-pressed="false" class="filter-chip rounded-lg border border-line bg-white px-4 py-2 text-sm font-bold transition hover:border-brand aria-pressed:border-navy aria-pressed:bg-navy aria-pressed:text-white">{{ $cat['label'] }} <span class="opacity-70">({{ count($cat['images']) }})</span></button>
                @endforeach
            </div>

            <div id="gallery-grid" class="mt-8 columns-2 gap-3 md:columns-3 md:gap-4 xl:columns-4">
                @foreach ($all as $item)
                    <a href="{{ asset('images/'.$item['key'].'.jpg') }}" data-lightbox="gallery" data-cat="{{ $item['cat'] }}" data-alt="{{ \App\Support\Content::alt($item['key']) }}" class="gallery-item photo-card mb-3 block break-inside-avoid overflow-hidden rounded-xl bg-soft md:mb-4">
                        @include('partials.photo', ['key' => $item['key'], 'class' => 'h-auto w-full', 'sizes' => '(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw'])
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pb-14" aria-labelledby="gallery-services-h">
        <div class="wrap">
            <h2 id="gallery-services-h" class="text-2xl font-extrabold">Повече за услугите</h2>
            <p class="mt-2 text-muted">Всяка категория снимки има страница с описание на работата.</p>
            <ul class="mt-5 flex flex-wrap gap-3">
                @foreach ($categories as $catKey => $cat)
                    @continue(empty($cat['service']))
                    <li><a href="{{ route('service', $cat['service']) }}" class="inline-flex rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-bold transition hover:border-brand hover:text-brand">{{ $cat['label'] }} → {{ config('site.services.'.$cat['service'].'.card_title') }}</a></li>
                @endforeach
                <li><a href="{{ route('service', 'otstranyavane-na-techove') }}" class="inline-flex rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-bold transition hover:border-brand hover:text-brand">Течове по покрива → {{ config('site.services.otstranyavane-na-techove.card_title') }}</a></li>
            </ul>
        </div>
    </section>

    @include('partials.cta')
@endsection
