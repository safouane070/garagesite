@php
    $route = 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode(config('brand.maps.query'));
    [$street, $town] = array_pad(explode(', ', config('brand.contact.address'), 2), 2, '');
    $today = now()->dayOfWeekIso;
    $special = \App\Support\OpeningHours::upcoming();
@endphp

<x-layouts.public title="Contact"
    description="Bezoek de showroom van Autobedrijf Rijswijk aan de Poldermeesterstraat 16 in Rijswijk. Bel, WhatsApp of stuur een bericht — we helpen je graag.">

    {{-- Wie hier komt wil bellen, appen of rijden: dat staat bovenaan, niet onder een sfeerfoto. --}}
    <section class="container-x pb-12 pt-12 lg:pb-16 lg:pt-20">
        <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-4">
            <h1 class="font-display text-4xl font-bold uppercase leading-[1.02] tracking-tight text-white sm:text-5xl lg:text-6xl">Bel, app of kom langs</h1>
            <x-open-status class="pb-1 text-base" />
        </div>
        <div class="mt-10 grid gap-3 md:grid-cols-3" data-fab-avoid>
            @foreach ([
                ['phone', 'Bellen', config('brand.contact.phone'), 'of ' . config('brand.contact.mobile'), 'tel:' . config('brand.contact.phone_href'), 'bg-brass-500 hover:bg-brass-600 text-white'],
                ['whatsapp', 'WhatsApp', 'Stuur een appje', 'Handig met een foto of advertentie erbij', 'https://wa.me/' . config('brand.contact.whatsapp'), 'bg-graphite-700 hover:bg-graphite-600 text-cream'],
                ['map-pin', 'Route', $street, $town, $route, 'bg-graphite-700 hover:bg-graphite-600 text-cream'],
            ] as [$icon, $label, $value, $sub, $url, $style])
                <a href="{{ $url }}" @if (! str_starts_with($url, 'tel:')) target="_blank" rel="noopener" @endif
                   class="group flex items-center gap-5 rounded-[4px] p-5 transition-[background-color,transform] duration-150 ease-out active:scale-[0.98] md:min-h-[13rem] md:flex-col md:items-start md:justify-between md:p-7 {{ $style }}">
                    <span class="flex w-auto items-center justify-between md:w-full">
                        <x-icon :name="$icon" class="h-7 w-7 {{ $icon === 'whatsapp' ? 'text-[#25D366]' : '' }}" />
                        <x-icon name="arrow-up-right" class="hidden h-5 w-5 opacity-60 transition-transform duration-200 ease-out group-hover:-translate-y-0.5 group-hover:translate-x-0.5 md:block" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm opacity-80">{{ $label }}</span>
                        <span class="block font-display text-xl font-bold leading-tight xl:text-2xl">{{ $value }}</span>
                        <span class="mt-1 block text-sm opacity-80">{{ $sub }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ═══════════ SHOWROOM + TIJDEN ═══════════ --}}
    <section class="band-light lg:grid lg:grid-cols-2">
        <div class="aspect-[4/3] lg:aspect-auto">
            <x-photo src="images/site/rs3" alt="De garagedeur met het logo van Autobedrijf Rijswijk, met een Audi RS3 ervoor" sizes="(min-width: 1024px) 50vw, 67vw" position="50% 50%" class="h-full w-full object-cover" />
        </div>
        <div class="px-5 py-12 sm:px-8 lg:max-w-[40rem] lg:py-20 lg:pl-16">
            <h2 class="h-section">Hier moet je zijn</h2>
            <p class="mt-4 leading-relaxed text-ink/75">{{ config('brand.opening_hours.note') }}</p>

            <dl class="mt-8 border-t border-ink/20">
                @foreach (config('brand.opening_hours.days') as $d)
                    @php $isToday = ! in_array(true, array_column($special, 'today'), true) && in_array($today, $d['weekdays'], true); @endphp
                    <div class="flex justify-between gap-6 border-b border-ink/20 py-3.5 {{ $isToday ? 'font-semibold' : 'text-ink/75' }}">
                        <dt>{{ $d['label'] }}@if ($isToday) <span class="ml-2 text-sm font-medium text-brass-600">vandaag</span>@endif</dt>
                        <dd class="whitespace-nowrap tabular">{{ $d['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($special)
                <h3 class="mt-7 font-semibold text-brass-600">Aangepaste openingstijden</h3>
                <dl class="mt-2 space-y-1.5">
                    @foreach ($special as $d)
                        <div class="flex justify-between gap-6 {{ $d['today'] ? 'font-semibold' : '' }}"><dt>{{ $d['label'] }}@if ($d['today']) <span class="ml-2 text-sm font-medium text-brass-600">vandaag</span>@endif</dt><dd class="whitespace-nowrap tabular">{{ $d['value'] }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </div>
    </section>

    {{-- ═══════════ FORMULIER ═══════════ --}}
    <section class="container-x grid gap-12 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
        <div class="lg:col-span-7">
            <x-lead-form type="vraag" title="Stuur ons een bericht"
                intro="Laat je gegevens achter, dan reageren we meestal binnen één werkdag." />
        </div>
        <aside class="lg:col-span-5">
            <h2 class="font-display text-2xl font-bold text-cream">Mailen of volgen</h2>
            <div class="mt-6 divide-y divide-hairline border-y border-hairline">
                <a href="mailto:{{ config('brand.contact.email') }}" class="group flex items-center justify-between gap-4 py-4 text-cream transition-colors hover:text-brass-300">
                    <span class="min-w-0 truncate font-medium">{{ config('brand.contact.email') }}</span>
                    <x-icon name="mail" class="h-5 w-5 shrink-0 text-cream/50" />
                </a>
                @foreach (config('brand.social') as $name => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="group flex items-center justify-between gap-4 py-4 text-cream transition-colors hover:text-brass-300">
                        <span class="font-medium">{{ $name }}</span>
                        <x-icon name="arrow-up-right" class="h-5 w-5 shrink-0 text-cream/50" />
                    </a>
                @endforeach
            </div>

            {{-- Kaart: pas na een klik (AVG) --}}
            <x-consent-embed class="mt-8"
                src="https://www.google.com/maps?q={{ urlencode(config('brand.maps.query')) }}&output=embed"
                title="Route naar {{ config('app.name') }}" provider="Google Maps" height="320px"
                button="Kaart laden" icon="map-pin" :fallback-url="$route" fallback-label="Route">
                <p class="font-display text-lg font-semibold text-cream">{{ config('brand.contact.address') }}</p>
            </x-consent-embed>
        </aside>
    </section>
</x-layouts.public>
