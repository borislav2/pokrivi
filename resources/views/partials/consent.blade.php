@php($analyticsOn = config('analytics.gtm_id') || config('analytics.ga4_id'))
@if ($analyticsOn)
    <div id="consent-banner" class="fixed inset-x-3 bottom-[5rem] z-[55] hidden max-h-[80dvh] overflow-y-auto rounded-xl border border-line bg-white p-5 shadow-lift md:inset-x-auto md:bottom-4 md:left-4 md:max-w-md" role="dialog" aria-modal="false" aria-labelledby="consent-title">
        <h2 id="consent-title" class="text-base font-extrabold">Бисквитки и статистика</h2>
        <p class="mt-2 text-sm leading-relaxed text-muted">Използваме необходими бисквитки за работата на сайта. С вашето съгласие ползваме и статистика, за да разбираме как се използва сайтът. Можете да откажете или да промените избора си по всяко време. <a href="{{ route('cookies') }}" class="font-bold text-navy underline">Бисквитки</a> · <a href="{{ route('privacy') }}" class="font-bold text-navy underline">Поверителност</a></p>

        <div id="consent-settings" class="mt-4 hidden space-y-3 border-t border-line pt-4 text-sm">
            <label class="flex items-start gap-3 opacity-70">
                <input type="checkbox" checked disabled class="mt-1 h-5 w-5 accent-[#10233f]">
                <span><b>Необходими</b><br><span class="text-muted">Работа на сайта и защита на формата. Винаги включени.</span></span>
            </label>
            <label class="flex items-start gap-3">
                <input type="checkbox" id="consent-analytics" class="mt-1 h-5 w-5 accent-[#c43d27]">
                <span><b>Статистика</b><br><span class="text-muted">Анонимна статистика за посещенията и кликовете (Google Analytics).</span></span>
            </label>
            <label class="flex items-start gap-3">
                <input type="checkbox" id="consent-marketing" class="mt-1 h-5 w-5 accent-[#c43d27]">
                <span><b>Маркетинг</b><br><span class="text-muted">Измерване на реклами. Изключено, докато не го разрешите.</span></span>
            </label>
            <button type="button" data-consent="save" class="btn btn-navy w-full !py-2.5 text-sm">Запази избора</button>
        </div>

        <div id="consent-actions" class="mt-4 grid grid-cols-2 gap-2">
            <button type="button" data-consent="accept" class="btn btn-brand !px-3 !py-2.5 text-sm">Приемам</button>
            <button type="button" data-consent="reject" class="btn btn-outline !px-3 !py-2.5 text-sm">Отказвам</button>
            <button type="button" data-consent="settings" class="col-span-2 text-center text-sm font-extrabold text-navy underline underline-offset-4" aria-expanded="false" aria-controls="consent-settings">Настройки</button>
        </div>
    </div>
    <script id="pb-analytics" type="application/json">{!! json_encode(['gtm' => config('analytics.gtm_id'), 'ga4' => config('analytics.ga4_id'), 'v' => config('analytics.consent_version')]) !!}</script>
    <script>
        /* Consent Mode defaults: everything denied until the visitor chooses. No tag is loaded here. */
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied', wait_for_update: 500 });
    </script>
@endif
