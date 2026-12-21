@php($pos = $pos ?? 'final_cta')
<section class="relative isolate overflow-hidden bg-navy-dark text-white">
    @include('partials.photo', ['key' => $photo ?? 'obekti-01', 'alt' => '', 'sizes' => '100vw', 'class' => 'absolute inset-0 -z-20 h-full w-full object-cover'])
    <div class="absolute inset-0 -z-10 bg-navy-dark/85"></div>
    <div class="wrap py-16 md:py-20">
        <div class="max-w-2xl">
            <p class="eyebrow eyebrow-light">{{ \App\Support\Claims::on('free_inspection') ? 'Безплатен оглед' : 'Оглед на покрива' }}</p>
            <h2 class="section-heading mt-3 text-white">{{ $title ?? 'Нека огледаме вашия покрив' }}</h2>
            <p class="mt-4 text-lg leading-relaxed text-slate-200">Разкажете ни за проблема и ще обсъдим подходящото решение за вашия обект.</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="{{ $pos }}" class="btn btn-brand btn-lg">
                    @include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5'])
                    {{ config('site.phone') }}
                </a>
                <a href="{{ $contactUrl ?? route('contact').'#inquiry' }}" data-track="quote_click" data-pos="{{ $pos }}" class="btn btn-outline-light btn-lg">Заявете оглед</a>
            </div>
        </div>
    </div>
</section>
