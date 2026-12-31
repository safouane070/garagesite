@php
    $images = $car->images;
    $photos = $images->map(fn ($p) => [
        'src' => $p->url(), 'srcset' => $p->srcset(), 'xs' => $p->xsUrl(),
        'ratio' => $p->width ? round($p->width / $p->height, 4) : 1.3333,
    ])->values();
    // 67vw: ±2x scherpte is op een 3x-telefoon genoeg; anders kiest hij toch de 2000 px-foto.
    $photoSizes = '(min-width: 1024px) 58vw, 67vw';
    // Specificaties per groep (Algemeen, Motor, Prestaties, Afmetingen, Historie), al opgemaakt.
    $specSections = $car->specSections();

    // Per-auto meta-description: échte specs i.p.v. één generieke zin.
    $metaDescription = trim(sprintf(
        '%s uit %s · %s · %s · %s. Te koop bij %s voor %s.',
        $car->title(), $car->year, $car->formattedMileage(),
        $car->fuel_type, $car->transmission, config('app.name'), $car->formattedPrice()
    ));
    $ogImage = $images->first()?->url();
    $forSale = $car->status !== \App\Enums\CarStatus::Sold;
    $whatsappText = 'Hallo, ik heb interesse in de ' . $car->title() . ' (' . $car->formattedPrice() . '): ' . route('cars.show', $car);

    $vehicleLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Vehicle',
        'name' => $car->title(),
        'brand' => ['@type' => 'Brand', 'name' => $car->brand],
        'model' => $car->model,
        'vehicleModelDate' => (string) $car->year,
        'productionDate' => (string) $car->year,
        'color' => $car->color,
        'bodyType' => $car->body_type,
        'fuelType' => $car->fuel_type,
        'vehicleTransmission' => $car->transmission,
        'mileageFromOdometer' => ['@type' => 'QuantitativeValue', 'value' => $car->mileage, 'unitCode' => 'KMT'],
        'image' => $images->map->url()->values(),
        'description' => \App\Support\CarDescription::display($car),
        'offers' => $car->price <= 0 ? null : [
            '@type' => 'Offer',
            'price' => number_format((float) $car->price, 2, '.', ''),
            'priceCurrency' => 'EUR',
            'availability' => $car->status === \App\Enums\CarStatus::Sold
                ? 'https://schema.org/SoldOut'
                : 'https://schema.org/InStock',
            'url' => route('cars.show', $car),
        ],
    ]);
@endphp

{{-- Bouwjaar + km in de titel: de dealer heeft soms vijf identieke auto's; zo heeft elk tabblad,
     zoekresultaat en gedeelde link toch een eigen naam. --}}
<x-layouts.public :title="$car->title() . ' · ' . $car->year . ' · ' . $car->formattedMileage()" :description="$metaDescription" :og-image="$ogImage"
    :whatsapp-text="$whatsappText">
    @push('head')
        <script type="application/ld+json">
            {!! json_encode($vehicleLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
        </script>
    @endpush

    {{-- Kruimelpad --}}
    <div class="container-x pt-6">
        <nav class="flex items-center gap-2 text-sm text-cream/70" aria-label="Kruimelpad">
            <a href="{{ route('home') }}" class="-my-3 py-3 transition hover:text-brass-300">Home</a>
            <x-icon name="chevron-right" class="h-3 w-3" />
            <a href="{{ route('cars.index') }}" class="-my-3 py-3 transition hover:text-brass-300">Aanbod</a>
            {{-- De autonaam staat er direct onder als h1; op een telefoon liep dit over twee regels. --}}
            <x-icon name="chevron-right" class="h-3 w-3 max-sm:hidden" />
            <span class="text-cream/70 max-sm:hidden">{{ $car->title() }}</span>
        </nav>
    </div>

    <div class="container-x grid gap-10 py-8 lg:grid-cols-12 lg:gap-12">
        {{-- ═══ Galerij ═══ --}}
        {{-- min-w-0: anders rekt de fotostrook (tientallen miniaturen) de gridkolom op mobiel op. --}}
        <div class="min-w-0 lg:col-span-7"
             x-data="gallery({ photos: @js($photos) })">
            {{-- Kader zo breed als de hoofdfoto: 4:3, of 5:3 zonder de balk van de dealer (DealerSite::cropBanner).
                 In 5:3 missen de andere foto's alleen de bovenrand; vergroot zie je ze heel. --}}
            <div class="relative {{ ($photos[0]['ratio'] ?? 0) > 1.5 ? 'aspect-[5/3]' : 'aspect-[4/3]' }} overflow-hidden rounded-[4px] border border-hairline bg-graphite-800 focus:outline-none focus-visible:ring-2"
                 tabindex="0" role="group" aria-roledescription="carrousel" aria-label="Fotogalerij (pijltjestoetsen of vegen)"
                 @keydown.arrow-left.prevent="prev()" @keydown.arrow-right.prevent="next()">
                @if ($images->isNotEmpty())
                    <div x-ref="track" tabindex="-1" class="photo-track h-full" :class="zoomed && '!overflow-x-hidden'"
                         @scroll.passive="scrolled($el, false)">
                        {{-- Eerste foto staat al in de HTML: zichtbaar zonder JS en direct
                             vindbaar voor de browser (snellere eerste weergave). --}}
                        <div class="relative" :aria-hidden="i !== 0">
                            <img src="{{ $images->first()->url() }}" alt="{{ $car->title() }} · foto 1"
                                 @if ($images->first()->srcset()) srcset="{{ $images->first()->srcset() }}" @endif
                                 sizes="{{ $photoSizes }}"
                                 onerror="this.parentElement.classList.add('geen-foto'); this.remove()"
                                 fetchpriority="high" decoding="async" @click="open()"
                                 class="photo-fx h-full w-full cursor-zoom-in object-cover object-bottom">
                        </div>
                        {{-- De rest laadt pas als hij bijna aan de beurt is (gallery.js: ready). --}}
                        <template x-for="n in photos.length - 1" :key="n">
                            <div class="photo-fx relative bg-cover bg-bottom" :style="placeholder(n)" :aria-hidden="i !== n">
                                <img x-show="ready[n]" :alt="{{ \Illuminate\Support\Js::from($car->title() . ' · foto ') }} + (n + 1)"
                                     sizes="{{ $photoSizes }}" :srcset="ready[n] && photos[n].srcset" :src="ready[n] && photos[n].src"
                                     onerror="this.parentElement.classList.add('geen-foto'); this.remove()"
                                     @load="finished(n)" x-on:error="finished(n)"{{-- @error is van Blade --}}
                                     decoding="async" @click="open()" class="h-full w-full cursor-zoom-in object-cover object-bottom">
                            </div>
                        </template>
                    </div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-scrim/30 to-transparent"></div>

                    {{-- Schermvullend bekijken (ook met toetsenbord) --}}
                    <button type="button" x-ref="openFull" @click="open()" aria-label="Vergroot foto's"
                            class="absolute bottom-4 right-4 inline-flex items-center gap-2 rounded-[3px] bg-scrim/70 px-3 py-3 text-xs font-medium text-onscrim backdrop-blur-md transition hover:bg-scrim/90 active:scale-[0.97]">
                        <x-icon name="maximize" class="h-4 w-4" /> Vergroot
                    </button>

                    @if ($images->count() > 1)
                    {{-- Teller: linksonder, rechtsboven staan op elke foto de BOVAG- en RDW-borden. --}}
                    <div class="absolute bottom-4 left-4 rounded-[3px] bg-scrim/70 px-2.5 py-1 text-xs text-onscrim/80 tabular backdrop-blur-md">
                        <span x-text="i + 1">1</span> / <span>{{ $images->count() }}</span>
                    </div>
                    @endif

                    {{-- Navigatie --}}
                    <template x-if="photos.length > 1">
                        <div>
                            <button @click="prev()" type="button" aria-label="Vorige foto"
                                    class="group absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-hairline bg-scrim/60 text-onscrim backdrop-blur-md transition hover:border-brass-500/60 hover:bg-scrim/80 active:scale-95">
                                <x-icon name="chevron-left" class="h-5 w-5" />
                            </button>
                            <button @click="next()" type="button" aria-label="Volgende foto"
                                    class="group absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-hairline bg-scrim/60 text-onscrim backdrop-blur-md transition hover:border-brass-500/60 hover:bg-scrim/80 active:scale-95">
                                <x-icon name="chevron-right" class="h-5 w-5" />
                            </button>
                        </div>
                    </template>
                @else
                    <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-cream/60">
                        <x-icon name="car" class="h-10 w-10" /><span class="text-xs">Geen foto</span>
                    </div>
                @endif
            </div>

            {{-- Lightbox: naar <body> verplaatst zodat de rest "inert" kan worden --}}
            @if ($images->isNotEmpty())
                <template x-teleport="body">
                    <dialog x-ref="lightbox" x-cloak
                         aria-label="Foto's van {{ $car->title() }}"
                         class="gallery-lightbox fixed inset-0 m-0 h-full max-h-none w-full max-w-none flex-col border-0 bg-black p-0 text-white"
                         @cancel.prevent="close()"
                         @keydown.arrow-left.window="full && prev()" @keydown.arrow-right.window="full && next()">
                        <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm text-white/75">
                            <span class="min-w-0 truncate tabular"><span x-text="i + 1"></span> / {{ $images->count() }} · {{ $car->title() }}</span>
                            <button type="button" x-ref="closeFull" @click="close()" aria-label="Sluiten"
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-white transition hover:bg-white/10">
                                <x-icon name="x" class="h-6 w-6" />
                            </button>
                        </div>
                        <div class="relative min-h-0 flex-1 pb-6">
                            <div x-ref="fullTrack" tabindex="-1" class="photo-track h-full" :class="zoomed && '!overflow-x-hidden'"
                                 @scroll.passive="scrolled($el, true)">
                                <template x-for="(photo, n) in photos" :key="n">
                                    {{-- cqh: de foto zo groot als het scherm toelaat, meteen op zijn eindmaat. --}}
                                    <div class="relative flex items-center justify-center px-2 [container-type:size]" :aria-hidden="i !== n" @click.self="close()">
                                        {{-- Pas laden bij openen. sizes: eerst de maat die de galerij al ophaalde, daarna de volle foto. --}}
                                        <div class="relative bg-cover bg-center" :style="{ ...placeholder(n), aspectRatio: photo.ratio, width: `min(100%, 100cqh * ${photo.ratio})` }">
                                        <img x-show="ready[n]" :alt="{{ \Illuminate\Support\Js::from($car->title() . ' · foto ') }} + (n + 1)"
                                             :sizes="sharp[n] ? '200vw' : '{{ $photoSizes }}'" :srcset="full && ready[n] && photo.srcset" :src="full && ready[n] && photo.src"
                                             onerror="this.parentElement.classList.add('geen-foto'); this.remove()"
                                             @load="loaded[n] = true; sharpen()" decoding="async"
                                             class="h-full w-full select-none object-contain">
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <template x-if="photos.length > 1">
                                <div>
                                    <button type="button" @click="prev()" aria-label="Vorige foto"
                                            class="absolute left-3 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/70 active:scale-95">
                                        <x-icon name="chevron-left" class="h-6 w-6" />
                                    </button>
                                    <button type="button" @click="next()" aria-label="Volgende foto"
                                            class="absolute right-3 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/70 active:scale-95">
                                        <x-icon name="chevron-right" class="h-6 w-6" />
                                    </button>
                                </div>
                            </template>
                        </div>
                    </dialog>
                </template>
            @endif

            {{-- Thumbnails --}}
            @if ($images->count() > 1)
                {{-- Eén scrollbare rij: 30+ foto's duwen de specs anders ver naar beneden. --}}
                <div x-ref="thumbs" class="scroll-thin relative mt-3 flex snap-x gap-2 overflow-x-auto pb-2 sm:gap-3">
                    @foreach ($images as $index => $image)
                        <button type="button" @click="go({{ $index }})"
                                :class="i === {{ $index }} ? 'border-brass-500 ring-1 ring-brass-500' : 'border-hairline opacity-70 hover:opacity-100'"
                                class="aspect-[4/3] w-20 shrink-0 snap-start overflow-hidden rounded-[3px] border transition sm:w-24"
                                aria-label="Toon foto {{ $index + 1 }}">
                            <img src="{{ $image->xsUrl() }}" alt="" loading="lazy" class="h-full w-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ═══ Infopaneel ═══ --}}
        <div class="lg:col-span-5">
            <div class="lg:sticky lg:top-24">
                <h1 class="font-display text-3xl font-bold leading-tight tracking-tight text-cream sm:text-4xl">
                    {{ $car->brand }} {{ $car->model }}
                </h1>
                @if ($car->cleanVariant())
                    <p class="mt-1 text-lg text-cream/65">{{ $car->cleanVariant() }}</p>
                @endif

                {{-- Kernspecs als één regel. Elk item draagt zijn scheidingspunt vóór zich; de lijst staat
                     één punt-breedte naar links en wordt afgeknipt, dus een regel begint nooit met "·". --}}
                <div class="mt-3 overflow-hidden">
                <dl class="-ml-5 flex flex-wrap items-center gap-y-1 text-sm text-cream/80 tabular">
                    @foreach (array_filter([
                        'Bouwjaar' => $car->year,
                        'Kilometerstand' => $car->formattedMileage(),
                        'Vermogen' => ($pk = (int) ($car->specs['vermogen_pk'] ?? 0)) ? "{$pk} pk" : null,
                        'Brandstof' => $car->fuel_type,
                        'Transmissie' => $car->transmission,
                    ]) as $label => $value)
                        <div class="flex items-center before:w-5 before:text-center before:text-cream/25 before:content-['·']">
                            <dt class="sr-only">{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                </div>

                {{-- Prijs: groot en wit; alleen een status tonen als die afwijkt. --}}
                <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <span class="font-display text-4xl font-bold tracking-tight text-white tabular sm:text-5xl">
                        {{ $car->formattedPrice() }}
                    </span>
                    @if ($car->status !== \App\Enums\CarStatus::Available)
                        <x-status-badge :status="$car->status" />
                    @endif
                    @if ($car->isVatDeductible())
                        <span class="rounded-[3px] border border-hairline px-2 py-1 text-xs font-medium text-cream/80">BTW aftrekbaar</span>
                    @endif
                </div>
                @if ($forSale && ($monthly = $car->monthlyFrom()))
                    @php
                        $lease = config('brand.finance.lease');
                    @endphp
                    <p class="mt-2 text-sm text-cream/70">
                        <a href="{{ route('financial-lease') }}" class="text-cream underline decoration-cream/25 underline-offset-4 transition-colors hover:text-brass-300">Financial lease</a>
                        vanaf <span class="font-semibold text-cream tabular">€ {{ number_format($monthly, 0, ',', '.') }}</span> p/m
                    </p>
                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-cream/55">
                        Voor ondernemers. {{ $lease['months'] }} maanden, geen aanbetaling, € {{ number_format($car->leaseClosing(), 0, ',', '.') }} slottermijn{{ $car->isVatDeductible() ? ', over de prijs excl. btw' : '' }}.
                        <a href="{{ route('financial-lease', ['prijs' => $car->leaseAmount()]) }}#rekenen"
                           class="text-cream/80 underline decoration-cream/25 underline-offset-4 transition-colors hover:text-brass-300">Bereken je eigen bedrag</a>
                    </p>
                @endif
                {{-- Geen bedrag = te goedkoop of te oud voor de leasepartner: dan ook niets beloven. --}}

                {{-- CTA: één hoofdactie; bellen/WhatsApp ernaast. Bezichtiging en inruil
                     kies je in het formulier (onderwerp), dat hoeft geen vier knoppen. --}}
                @if ($forSale)
                    {{-- Echte link naar het formulier (werkt ook zonder JS); met JS kiest de
                         knop meteen het onderwerp en zet de cursor in het naamveld. --}}
                    <div id="snelacties" class="mt-7 grid grid-cols-2 gap-3" x-data>
                        <a href="#contact" class="btn btn-primary col-span-2 py-3.5 text-base"
                           @click.prevent="$store.lead.start('proefrit')">
                            Proefrit aanvragen
                        </a>
                        <a href="tel:{{ config('brand.contact.phone_href') }}" class="btn btn-outline">
                            <x-icon name="phone" class="h-4 w-4" /> Bel ons
                        </a>
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', (string) config('brand.contact.whatsapp')) }}?text={{ rawurlencode($whatsappText) }}"
                           target="_blank" rel="noopener" class="btn btn-outline">
                            <x-icon name="whatsapp" class="h-4 w-4" /> WhatsApp
                        </a>
                    </div>
                @else
                    <p class="mt-6 text-sm text-cream/70">
                        Deze auto is verkocht. Bekijk ons <a href="{{ route('cars.index') }}" class="text-brass-300 underline underline-offset-4">actuele aanbod</a>.
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- ═══ Beschrijving + specificaties ═══
         Eén linkerrand, één raster. Beschrijving op leesbreedte; daaronder alle specgroepen
         (Algemeen voorop) in kolommen die de browser zelf in hoogte verdeelt: geen gaten
         naast een korte groep, en geen tweede raster dat net niet uitlijnt. --}}
    <div class="container-x rule-t py-14">
        <h2 class="font-display text-2xl font-bold text-cream">Over deze {{ $car->brand }}</h2>
        {{-- whitespace-pre-line: alinea's die de beheerder intypt blijven alinea's. --}}
        <p class="mt-4 max-w-3xl whitespace-pre-line leading-relaxed text-cream/70">{{ \App\Support\CarDescription::display($car) }}</p>

        <h2 class="mt-14 font-display text-2xl font-bold text-cream">Specificaties</h2>
        <div class="mt-6 gap-x-12 max-sm:-mb-10 sm:columns-2 lg:columns-3">{{-- -mb-10: de marge van de laatste groep; in kolommen telt die niet mee --}}
            @foreach ($specSections as $title => $rows)
                <section aria-labelledby="specs-{{ Str::slug($title) }}" class="mb-10 break-inside-avoid">
                    <h3 id="specs-{{ Str::slug($title) }}" class="text-sm font-semibold text-cream">{{ $title }}</h3>
                    <dl class="mt-3 divide-y divide-hairline border-y border-hairline">
                        @foreach ($rows as $label => $value)
                            <div class="flex items-baseline justify-between gap-6 py-2.5">
                                <dt class="text-sm text-cream/65">{{ $label }}</dt>
                                <dd class="text-right text-sm font-medium text-cream tabular">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </div>

    {{-- ═══ Uitrusting + aflevering ═══ --}}
    <div class="container-x rule-t py-14">
        <div class="grid gap-12 lg:grid-cols-12">
            @php
                ['highlights' => $highlights, 'groups' => $groups, 'count' => $optionCount] = $car->equipment();
                $long = $optionCount > 12; // korte lijst: meteen de groepen, geen samenvatting erboven
            @endphp

            {{-- Uitrusting. Was: tot 74 regels met elk hetzelfde rode vinkje, op alfabet. Nu: de zes
                 opties waar kopers op letten groot bovenaan, de rest per categorie als rustige tekst
                 (zo vind je "stoelverwarming" in Comfort zonder de hele lijst te lezen). --}}
            @if ($optionCount)
                <div class="lg:col-span-8" x-data="{ all: {{ $long ? 'false' : 'true' }} }">
                    <h2 class="font-display text-2xl font-bold text-white">Uitrusting</h2>

                    @if ($long)
                        <ul class="mt-5 grid border-t border-hairline sm:grid-cols-2 sm:gap-x-8 lg:grid-cols-3">
                            @foreach ($highlights as $h)
                                <li class="border-b border-hairline py-3.5 font-medium text-white">{{ $h }}</li>
                            @endforeach
                        </ul>
                        <button @click="all = !all" type="button" class="btn btn-outline mt-6 w-full sm:w-auto"
                                :aria-expanded="all" aria-controls="alle-opties">
                            <span x-text="all ? 'Minder tonen' : 'Alle {{ $optionCount }} opties per categorie'">Alle {{ $optionCount }} opties per categorie</span>
                            <x-icon name="chevron-down" class="h-4 w-4 transition-transform duration-200 ease-out" x-bind:class="all && 'rotate-180'" />
                        </button>
                    @endif

                    <div id="alle-opties" @if ($long) x-show="all" x-cloak x-transition.opacity.duration.150ms @endif
                         class="mt-8 gap-x-10 max-sm:-mb-8 sm:columns-2">{{-- -mb-8: zie hierboven --}}
                        @foreach ($groups as $group => $items)
                            <section aria-labelledby="opties-{{ Str::slug($group) }}" class="mb-8 break-inside-avoid">
                                <h3 id="opties-{{ Str::slug($group) }}" class="flex items-baseline gap-2 text-sm font-semibold text-white">
                                    {{ $group }} <span class="font-normal text-cream/50 tabular">{{ count($items) }}</span>
                                </h3>
                                <ul class="mt-2 space-y-1.5 text-sm leading-snug text-cream/70">
                                    @foreach ($items as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Belofte van de dealer, geen optie van de auto: daarom een eigen vak, zonder icoontjes
                 die het op de optielijst lieten lijken. --}}
            <aside aria-label="Inbegrepen bij aflevering" class="{{ $optionCount ? 'lg:col-span-4' : 'lg:col-span-6 lg:col-start-4' }}">
                <div class="rounded-[4px] border border-hairline bg-graphite-700/40 p-6 lg:sticky lg:top-24">
                    <h2 class="font-display text-lg font-bold text-white">Inbegrepen bij aflevering</h2>
                    <ul class="mt-3 divide-y divide-hairline text-sm text-cream/80">
                        @foreach ([
                            'BOVAG-garantie (' . config('brand.trust.warranty_months') . ' maanden)',
                            'Onderhoudsbeurt vóór aflevering',
                            'Nieuwe APK',
                            'Geen afleverkosten',
                            'Inruil & financiering mogelijk',
                        ] as $item)
                            <li class="py-2.5">{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </div>

    {{-- ═══ Interesseformulier ═══ --}}
    <div class="container-x rule-t py-14">
        <div class="grid gap-12 lg:grid-cols-12 lg:gap-16">
            <x-lead-form class="lg:col-span-7" :car="$car" type="bezichtiging"
                title="Interesse in deze {{ $car->brand }}?"
                intro="Plan een bezichtiging of stel je vraag. We reageren meestal binnen één werkdag." />
            <x-direct-contact class="lg:col-span-5" :message="$whatsappText" />
        </div>
    </div>

    {{-- ═══ Vergelijkbaar ═══ --}}
    @if ($related->isNotEmpty())
        <section class="container-x rule-t py-14">
            <h2 class="font-display text-2xl font-bold text-cream">Misschien ook interessant</h2>
            <div class="car-rail mt-6 lg:grid-cols-3">
                @foreach ($related as $item)
                    <x-car-card :car="$item" rail />
                @endforeach
            </div>
        </section>
    @endif

    {{-- ═══ Vaste actiebalk (mobiel) ═══
         Prijs + acties altijd binnen handbereik, behalve waar ze al staan: zolang de snelacties
         in beeld zijn, en bij het formulier. Op een telefoon staan prijs en knoppen bij binnenkomst
         onder de foto buiten beeld, dus de balk is er meteen. Vervangt de zwevende WhatsApp-knop. --}}
    @if ($forSale)
        <div x-data="{ show: false }"
             x-init="
                const ctas = document.getElementById('snelacties'), form = document.getElementById('contact');
                let ctasVisible = true, atForm = false;
                const update = () => show = !ctasVisible && !atForm;
                new IntersectionObserver(([e]) => { ctasVisible = e.isIntersecting; update(); }).observe(ctas);
                // Opgerekt gebied: ook een sprong voorbij het formulier (snelle veeg) telt als 'erbij'.
                // atForm: het formulier is in beeld gekomen of al gepasseerd.
                if (form) new IntersectionObserver(([e]) => { atForm = e.isIntersecting; update(); },
                    { rootMargin: '99999px 0px 0px 0px' }).observe(form);
             "
             :class="show ? 'translate-y-0' : 'translate-y-full'"
             :inert="!show" x-cloak
             class="fixed inset-x-0 bottom-0 z-40 border-t border-hairline bg-ink/90 pb-[env(safe-area-inset-bottom)] backdrop-blur-lg transition-transform duration-200 ease-out motion-reduce:transition-none lg:hidden">
            <div class="container-x flex items-center gap-2 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs text-cream/65">{{ $car->brand }} {{ $car->model }}</p>
                    <p class="truncate font-display text-lg font-bold leading-tight text-white tabular sm:text-xl">{{ $car->formattedPrice() }}</p>
                </div>
                <a href="tel:{{ config('brand.contact.phone_href') }}" class="btn btn-outline h-11 w-11 shrink-0 px-0" aria-label="Bel ons">
                    <x-icon name="phone" class="h-5 w-5" />
                </a>
                <x-whatsapp-button :text="$whatsappText" class="!h-11 !w-11 shrink-0 !rounded-[3px] border border-hairline" />
                <a href="#contact" class="btn btn-primary h-11 shrink-0"
                   @click.prevent="$store.lead.start('proefrit')">
                    Proefrit
                </a>
            </div>
        </div>
    @endif
    @if ($prepared)
        {{-- Deze pagina is vooraf klaargezet: de weergave telt pas als hij in beeld komt. --}}
        <script>
            (() => {
                const seen = () => navigator.sendBeacon(@js(route('cars.viewed', $car)), new URLSearchParams({ _token: @js(csrf_token()) }));
                document.prerendering ? document.addEventListener('prerenderingchange', seen, { once: true }) : seen();
            })();
        </script>
    @endif
</x-layouts.public>
