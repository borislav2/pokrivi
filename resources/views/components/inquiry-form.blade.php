@props(['service' => null, 'heading' => 'Заявете оглед на покрива'])

@php
    $services = config('site.services');
    $selected = old('service', $service);
    $photoCfg = config('inquiries.photos');
    $urgency = old('urgency', 'unknown');
    $phoneHref = config('site.phone_href');
@endphp

<div class="rounded-2xl border border-sand bg-white p-6 sm:p-8" id="inquiry">
    <h2 class="text-2xl font-extrabold">{{ $heading }}</h2>
    <p class="mt-2 text-ink-soft">Оставете телефон и ще ви се обадим за безплатен оглед и оферта. Снимка на покрива ни помага да се подготвим.</p>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900" role="alert" tabindex="-1" id="inquiry-errors">
            <p class="font-extrabold">Запитването не беше изпратено.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <p class="mt-3 font-bold">Може да ни се обадите директно: <a href="tel:{{ $phoneHref }}" class="underline">{{ config('site.phone') }}</a></p>
        </div>
    @endif

    <form id="inquiry-form" method="POST" action="{{ route('inquiries.store') }}" enctype="multipart/form-data" class="mt-8 space-y-5" novalidate>
        @csrf
        <input type="hidden" name="submission_token" value="{{ old('submission_token', (string) \Illuminate\Support\Str::uuid()) }}">
        <input type="hidden" name="source_page" value="{{ '/'.ltrim(request()->path(), '/') }}">

        {{-- Honeypot: invisible to people, tempting to bots. --}}
        <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
            <label for="company_website">Не попълвайте това поле</label>
            <input id="company_website" name="company_website" type="text" tabindex="-1" autocomplete="off" value="">
        </div>

        <div>
            <label for="phone" class="mb-2 block text-sm font-extrabold">Телефон за връзка *</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" required autocomplete="tel" value="{{ old('phone') }}" placeholder="напр. 088 123 4567"
                   class="w-full rounded-xl border bg-cream px-4 py-3.5 outline-none transition focus:border-brand focus:bg-white {{ $errors->has('phone') ? 'border-red-500' : 'border-ink/15' }}">
            @error('phone')<p class="mt-1 text-sm font-bold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="mb-2 block text-sm font-extrabold">Име <span class="font-normal text-ink-soft">(по желание)</span></label>
                <input id="name" name="name" type="text" autocomplete="name" maxlength="100" value="{{ old('name') }}"
                       class="w-full rounded-xl border border-ink/15 bg-cream px-4 py-3.5 outline-none transition focus:border-brand focus:bg-white">
            </div>
            <div>
                <label for="location" class="mb-2 block text-sm font-extrabold">Населено място <span class="font-normal text-ink-soft">(по желание)</span></label>
                <input id="location" name="location" type="text" maxlength="100" autocomplete="address-level2" value="{{ old('location') }}" placeholder="напр. Бургас, Сарафово"
                       class="w-full rounded-xl border border-ink/15 bg-cream px-4 py-3.5 outline-none transition focus:border-brand focus:bg-white">
            </div>
        </div>

        <div>
            <label for="service" class="mb-2 block text-sm font-extrabold">Каква услуга търсите? *</label>
            <select id="service" name="service" required class="w-full rounded-xl border bg-cream px-4 py-3.5 outline-none transition focus:border-brand focus:bg-white {{ $errors->has('service') ? 'border-red-500' : 'border-ink/15' }}">
                <option value="">Изберете услуга</option>
                @foreach ($services as $slug => $s)
                    <option value="{{ $slug }}" @selected($selected === $slug)>{{ $s['title'] }}</option>
                @endforeach
                <option value="drugo" @selected($selected === 'drugo')>Друго / не съм сигурен</option>
            </select>
            @error('service')<p class="mt-1 text-sm font-bold text-red-700">{{ $message }}</p>@enderror
        </div>

        <fieldset>
            <legend class="mb-2 block text-sm font-extrabold">Има ли активен теч? <span class="font-normal text-ink-soft">(по желание)</span></legend>
            <div class="flex flex-wrap gap-3">
                @foreach (['yes' => 'Да', 'no' => 'Не', 'unknown' => 'Не знам'] as $value => $label)
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-ink/15 bg-cream px-4 py-3 text-sm font-bold has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                        <input type="radio" name="urgency" value="{{ $value }}" @checked($urgency === $value) class="accent-[#c4501d]">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div>
            <label for="message" class="mb-2 block text-sm font-extrabold">Допълнителна информация <span class="font-normal text-ink-soft">(по желание)</span></label>
            <textarea id="message" name="message" rows="4" maxlength="2000" placeholder="Вид покрив, приблизителна площ, къде тече, кога искате да започнем."
                      class="w-full rounded-xl border border-ink/15 bg-cream px-4 py-3.5 outline-none transition focus:border-brand focus:bg-white">{{ old('message') }}</textarea>
        </div>

        <div>
            <span class="mb-2 block text-sm font-extrabold">Снимки <span class="font-normal text-ink-soft">(по желание, до {{ $photoCfg['max_files'] }}, до {{ intdiv($photoCfg['max_kb'], 1024) }} MB всяка)</span></span>
            <div class="flex flex-wrap gap-3">
                <label class="btn btn-outline cursor-pointer !py-3 text-sm">
                    Избери снимки
                    <input id="photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <label class="btn btn-outline cursor-pointer !py-3 text-sm md:hidden">
                    Снимай сега
                    <input id="photo-camera" type="file" accept="image/*" capture="environment" class="sr-only">
                </label>
            </div>
            <p id="photo-error" class="mt-2 hidden text-sm font-bold text-red-700" role="alert"></p>
            <ul id="photo-previews" class="mt-3 grid grid-cols-3 gap-3"></ul>
            @error('photos')<p class="mt-1 text-sm font-bold text-red-700">{{ $message }}</p>@enderror
            @error('photos.*')<p class="mt-1 text-sm font-bold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="consent" value="1" required @checked(old('consent')) class="mt-1 h-5 w-5 shrink-0 accent-[#c4501d]">
                <span>Съгласен/на съм да обработите данните и снимките ми, за да се свържете с мен във връзка с това запитване.
                    @if (config('inquiries.privacy_url'))<a href="{{ config('inquiries.privacy_url') }}" class="font-bold text-brand underline" target="_blank" rel="noopener">Повече информация</a>@endif
                </span>
            </label>
            @error('consent')<p class="mt-1 text-sm font-bold text-red-700">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs text-ink-soft">Използваме данните само за връзка по запитването. Снимките се пазят до {{ $photoCfg['retention_days'] }} дни.</p>
        </div>

        <button type="submit" id="inquiry-submit" class="btn btn-brand w-full !py-4 text-lg">Изпратете заявка</button>
        <p class="text-center text-sm text-ink-soft">Предпочитате разговор? Обадете се на <a href="tel:{{ $phoneHref }}" class="font-extrabold text-brand">{{ config('site.phone') }}</a>.</p>
    </form>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                var form = document.getElementById('inquiry-form');
                if (!form) return;

                var MAX = {{ (int) $photoCfg['max_files'] }};
                var MAX_BYTES = {{ (int) $photoCfg['max_kb'] }} * 1024;
                var TYPES = ['image/jpeg', 'image/png', 'image/webp'];
                var gallery = document.getElementById('photos');
                var camera = document.getElementById('photo-camera');
                var list = document.getElementById('photo-previews');
                var errorBox = document.getElementById('photo-error');
                var submit = document.getElementById('inquiry-submit');
                var canManage = typeof DataTransfer !== 'undefined';
                var files = [];

                function say(msg) {
                    errorBox.textContent = msg || '';
                    errorBox.classList.toggle('hidden', !msg);
                }

                function sync() {
                    var dt = new DataTransfer();
                    files.forEach(function (f) { dt.items.add(f); });
                    gallery.files = dt.files;
                    list.innerHTML = '';
                    files.forEach(function (f, i) {
                        var li = document.createElement('li');
                        li.className = 'relative overflow-hidden rounded-xl bg-sand';
                        var img = document.createElement('img');
                        img.className = 'aspect-square w-full object-cover';
                        img.alt = 'Избрана снимка ' + (i + 1);
                        img.src = URL.createObjectURL(f);
                        img.onload = function () { URL.revokeObjectURL(img.src); };
                        var rm = document.createElement('button');
                        rm.type = 'button';
                        rm.className = 'absolute right-1 top-1 flex h-8 w-8 items-center justify-center rounded-full bg-ink/80 text-lg font-extrabold leading-none text-white';
                        rm.setAttribute('aria-label', 'Премахни снимка ' + (i + 1));
                        rm.textContent = '×';
                        rm.addEventListener('click', function () { files.splice(i, 1); say(''); sync(); });
                        li.appendChild(img);
                        li.appendChild(rm);
                        list.appendChild(li);
                    });
                }

                function add(incoming) {
                    say('');
                    Array.prototype.forEach.call(incoming, function (f) {
                        if (files.length >= MAX) { say('Може да качите до ' + MAX + ' снимки.'); return; }
                        if (TYPES.indexOf(f.type) === -1) { say('Позволени са само JPG, PNG и WebP снимки.'); return; }
                        if (f.size > MAX_BYTES) { say('Всяка снимка трябва да е до {{ intdiv($photoCfg['max_kb'], 1024) }} MB.'); return; }
                        files.push(f);
                    });
                    sync();
                }

                if (canManage) {
                    gallery.addEventListener('change', function () { add(gallery.files); });
                    if (camera) camera.addEventListener('change', function () { add(camera.files); camera.value = ''; });
                }

                // Double-submit guard: one click only; the server also de-duplicates by token.
                var sent = false;
                form.addEventListener('submit', function (e) {
                    if (sent) { e.preventDefault(); return; }
                    sent = true;
                    submit.disabled = true;
                    submit.textContent = 'Изпращане…';
                });
                window.addEventListener('pageshow', function (e) {
                    if (e.persisted) { sent = false; submit.disabled = false; submit.textContent = 'Изпратете заявка'; }
                });

                var errs = document.getElementById('inquiry-errors');
                if (errs) errs.focus();
            })();
        </script>
    @endpush
@endonce
