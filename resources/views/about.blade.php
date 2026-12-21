@extends('layouts.site')

@section('title', 'За нас | Покривни услуги в Бургас')
@section('meta_description', 'Научете повече за нашия екип, опита и ангажимента ни към надеждни покривни и строителни решения в Бургас.')

@section('content')
    @include('partials.page-hero', ['eyebrow' => 'За нас', 'heading' => 'Надеждни покривни решения с опит и отговорност', 'lead' => 'Работим с частни клиенти и фирми, които търсят качествена работа, професионално отношение и спазени срокове.', 'crumbs' => [['Начало', route('home')], ['За нас', null]]])

    <section class="py-14 md:py-20">
        <div class="wrap grid items-center gap-10 lg:grid-cols-2 lg:gap-14">
            <div class="overflow-hidden rounded-xl bg-soft shadow-card">
                @include('partials.photo', ['key' => 'obekti-01', 'alt' => 'Завършен обект – къща с нов покрив и веранда', 'priority' => true, 'sizes' => '(min-width: 1024px) 50vw, 100vw', 'class' => 'aspect-[4/3] w-full object-cover'])
            </div>
            <div>
                <p class="eyebrow">Нашият подход</p>
                <h2 class="section-heading mt-3">От първия оглед до последната проверка</h2>
                <div class="mt-5 space-y-4 text-lg leading-relaxed text-muted">
                    <p>Всеки покрив за нас е личен ангажимент. Първо се запознаваме с вашия обект и нужди, след това предлагаме реалистично решение с индивидуална оферта.</p>
                    <p>По време на изпълнението следим качеството на материалите и монтажа, а след приключване проверяваме всичко заедно с вас.</p>
                </div>
                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <a href="tel:{{ config('site.phone_href') }}" data-track="phone_click" data-pos="about" class="btn btn-brand">@include('partials.icon', ['name' => 'phone', 'class' => 'h-5 w-5']){{ config('site.phone') }}</a>
                    <a href="{{ route('contact') }}#inquiry" data-track="quote_click" data-pos="about" class="btn btn-outline">Заявете оглед</a>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-soft py-14 md:py-20">
        <div class="wrap">
            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (array_merge(\App\Support\Claims::confirmed() ? array_map(fn ($c) => ['icon' => 'award', 'title' => $c['value'], 'text' => $c['label']], \App\Support\Claims::confirmed()) : [], \App\Support\Claims::benefits()) as $item)
                    <li class="card flex items-start gap-4 p-6">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-brand-tint p-2.5 text-brand">@include('partials.icon', ['name' => $item['icon']])</span>
                        <span>
                            <span class="block text-lg font-extrabold">{{ $item['title'] }}</span>
                            <span class="mt-0.5 block text-muted">{{ $item['text'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="py-14 md:py-20">
        <div class="wrap">
            <div class="max-w-2xl">
                <p class="eyebrow">Защо ние</p>
                <h2 class="section-heading mt-3">Градим доверие във всеки проект</h2>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['check', 'Професионализъм', 'Екипът ни работи внимателно и според стандартите в бранша.'],
                    ['shield', 'Издръжливи материали', 'Използваме системи, които издържат на лошо време и на годините.'],
                    ['frame', 'Точен подход', 'Всеки проект се планира според условията на обекта и желанията ви.'],
                    ['chat', 'Личен контакт', 'Винаги сме на разположение да ви консултираме и да помогнем с избора.'],
                ] as [$icon, $title, $text])
                    <div class="card p-6">
                        <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-brand-tint p-3 text-brand">@include('partials.icon', ['name' => $icon])</span>
                        <h3 class="mt-5 text-lg font-extrabold">{{ $title }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.cta', ['title' => 'Нека обсъдим вашия проект'])
@endsection
