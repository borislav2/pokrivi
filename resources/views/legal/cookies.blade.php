@extends('layouts.site')

@section('title', 'Политика за бисквитки | '.config('site.name'))
@section('meta_description', 'Какви бисквитки и локално съхранение използва сайтът, за какво служат и как да промените или оттеглите съгласието си.')
@unless (config('legal.confirmed'))
    @section('robots', 'noindex, nofollow')
@endunless

@php
    use App\Support\Legal;
    $analytics = config('analytics.gtm_id') || config('analytics.ga4_id');
@endphp

@section('content')
    @include('legal._draft')
    @include('partials.page-hero', ['eyebrow' => 'Бисквитки', 'heading' => 'Политика за бисквитки', 'crumbs' => [['Начало', route('home')], ['Бисквитки', null]]])

    <section class="py-10 md:py-16">
        <div class="wrap max-w-3xl space-y-8 leading-relaxed text-muted [&_h2]:mb-3 [&_h2]:text-xl [&_h2]:font-extrabold [&_h2]:text-navy">
            <p>Последна промяна: {{ Legal::value('last_updated', 'дата') }}. Администратор: {{ Legal::value('company_name', 'наименование на фирмата / ЕТ') }}. Повече за личните данни – в <a href="{{ route('privacy') }}" class="font-bold text-brand underline">Политиката за поверителност</a>.</p>

            <div>
                <h2>Необходими (винаги включени)</h2>
                <div class="overflow-x-auto"><table class="w-full min-w-[34rem] border-collapse text-left text-sm">
                    <thead><tr class="border-b border-line text-navy"><th class="py-2 pr-3">Име</th><th class="py-2 pr-3">За какво</th><th class="py-2">Срок</th></tr></thead>
                    <tbody class="align-top [&_td]:border-b [&_td]:border-line [&_td]:py-2 [&_td]:pr-3">
                        <tr><td><code>{{ config('session.cookie') }}</code></td><td>Сесия на сайта и защита на формата.</td><td>до {{ config('session.lifetime') }} минути</td></tr>
                        <tr><td><code>XSRF-TOKEN</code></td><td>Защита на формата от подправени заявки.</td><td>до {{ config('session.lifetime') }} минути</td></tr>
                        <tr><td><code>pb_consent</code> (локално съхранение в браузъра)</td><td>Запомня избора ви за бисквитките.</td><td>докато го промените или изчистите</td></tr>
                    </tbody>
                </table></div>
            </div>

            <div>
                <h2>Статистика (само с ваше съгласие)</h2>
                @if ($analytics)
                    <p>Ако приемете, зареждаме Google Tag Manager и Google Analytics 4, които отчитат посещенията и кликовете (на телефон, на бутони „Заяви оглед“, отваряне на снимки, попълване на формата). Към тях не се изпращат име, телефон, текст от формата или снимки. Google може да постави бисквитки като <code>_ga</code> и <code>_ga_*</code>; срок: {{ Legal::confirm('срок според документацията на Google / настройките на GA4') }}.</p>
                @else
                    <p>Към момента сайтът не ползва статистика и не зарежда външни скриптове за проследяване.</p>
                @endif
            </div>

            <div>
                <h2>Маркетинг</h2>
                <p>Рекламно проследяване и ремаркетинг не се ползват – сигналите за реклами (ad_storage, ad_user_data, ad_personalization) винаги остават отказани. Не са конфигурирани рекламни тагове {{ Legal::confirm('потвърдете след настройка на GTM контейнера') }}.</p>
            </div>

            <div>
                <h2>Промяна или оттегляне на съгласието</h2>
                @if ($analytics)
                    <p>Можете да промените избора си по всяко време – оттеглянето е толкова лесно, колкото и даването.</p>
                    <button type="button" data-consent="open" class="btn btn-navy mt-3">Настройки за бисквитки</button>
                    <p class="mt-3">Същата връзка има и във футъра на всяка страница. При оттегляне страницата се презарежда и тагът на Google повече не се зарежда; бисквитките на Google, които сайтът може да изтрие, се изтриват.</p>
                @else
                    <p>Когато сайтът включи статистика, тук ще има бутон за промяна на избора.</p>
                @endif
            </div>
        </div>
    </section>
@endsection
