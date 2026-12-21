@extends('layouts.site')

@section('title', 'Галерия | Покривни услуги в Бургас')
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
                    <a href="{{ asset('images/'.$item['key'].'.jpg') }}" data-lightbox="gallery" data-cat="{{ $item['cat'] }}" data-alt="{{ $item['label'] }} – Бургас" class="gallery-item photo-card mb-3 block break-inside-avoid overflow-hidden rounded-xl bg-soft md:mb-4">
                        @include('partials.photo', ['key' => $item['key'], 'alt' => $item['label'].' – Бургас', 'class' => 'h-auto w-full', 'sizes' => '(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw'])
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.cta')
@endsection
