@php
    $stock = \App\Models\Car::stockByBrand();
    $copy = [
        'inkoop' => [
            'title' => 'Verkoop je auto',
            'intro' => 'Vermeld in je bericht het kenteken, de kilometerstand en de staat van de auto. Dan nemen we contact met je op om de mogelijkheden te bespreken.',
        ],
        'aankoop' => [
            'title' => 'Bespreek aankoopbegeleiding',
            'intro' => 'Deel de advertentielink, je budget en je vragen in het bericht. Dan bespreken we hoe we je bij de aankoop kunnen helpen.',
        ],
        'zoekopdracht' => [
            'title' => 'Plaats een zoekopdracht',
            'intro' => 'Vertel ons welk merk, model en welke uitvoering je zoekt, wat je budget is en wat je belangrijk vindt. Dan zoeken we gericht met je mee.',
        ],
    ];
    // Zonder JavaScript herlaadt de link de pagina met het juiste onderwerp.
    $form = fn (string $type) => route('diensten', ['onderwerp' => $type]) . '#contact';
@endphp

<x-layouts.public title="Diensten"
    description="Verkoop je auto, bekijk onze occasions of vraag hulp bij de aankoop en het zoeken van een auto.">

    <x-page-hero title="Auto verkopen, kopen of laten zoeken"
        intro="Wil je je auto verkopen? Begin met je kenteken, dan bekijken wij wat hij waard is."
        image="images/site/rsq8" alt="Audi RS Q8 voor de deur van Autobedrijf Rijswijk" position="50% 45%">
        {{-- De velden hebben bewust geen name: een kenteken hoort niet in het webadres of de serverlogs.
             Alpine zet ze in het bericht van het formulier onderaan. --}}
        <form action="{{ $form('inkoop') }}" method="get" data-fab-avoid
              x-data="{ plate: '', km: '' }"
              @submit.prevent="$store.lead.start('inkoop', `Kenteken: ${plate.toUpperCase()}\nKilometerstand: ${km} km\nStaat van de auto: `)"
              class="mt-8 max-w-md">
            <input type="hidden" name="onderwerp" value="inkoop">
            <div class="grid grid-cols-[1.35fr_1fr] gap-3">
                <div>
                    <label for="plate" class="field-label">Kenteken</label>
                    <div class="flex h-12 overflow-hidden rounded-[4px] bg-[#F6BE00] focus-within:ring-2 focus-within:ring-cream">
                        <span class="flex w-8 shrink-0 items-end justify-center bg-[#003DA5] pb-1.5 text-xs font-bold text-white" aria-hidden="true">NL</span>
                        <input id="plate" x-model="plate" required minlength="6" maxlength="8" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="AB-123-C"
                               class="w-full min-w-0 border-0 bg-transparent px-3 font-display text-xl font-bold uppercase tracking-wider text-ink placeholder:text-ink/35 focus:ring-0 focus-visible:ring-0 focus-visible:ring-offset-0">
                    </div>
                </div>
                <div>
                    <label for="km" class="field-label">Kilometerstand</label>
                    <input id="km" x-model="km" required inputmode="numeric" pattern="[0-9.]+" title="Alleen cijfers" autocomplete="off" placeholder="85.000" class="field-input h-12 tabular">
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3 min-h-12 w-full">Vraag wat je auto waard is <x-icon name="arrow-right" class="h-4 w-4" /></button>
        </form>
    </x-page-hero>

    {{-- ═══════════ INKOOP ═══════════ --}}
    <section id="inkoop" class="band-light scroll-mt-16">
        <div class="container-x grid gap-12 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
            <div class="lg:col-span-7">
                <h2 class="font-display text-3xl font-bold uppercase leading-[1.05] tracking-tight sm:text-4xl">Zo verkoop je je auto aan ons</h2>
                <ol class="mt-10 space-y-8">
                    @foreach ([
                        ['Stuur kenteken en kilometerstand', 'Vertel er eerlijk bij wat er mankeert. Dan klopt de eerste inschatting en zijn er later geen verrassingen.'],
                        ['Kom langs voor de taxatie', 'We bekijken de auto en maken een taxatierapport. Je ziet waar onze prijs vandaan komt.'],
                        ['Kies: verkopen of inruilen', 'Neem het bedrag, of gebruik het voor een andere auto uit onze voorraad. De vrijwaring regelen we samen.'],
                    ] as [$title, $text])
                        <li class="grid grid-cols-[3.25rem_1fr] items-start">
                            <span class="font-display text-4xl font-bold leading-none text-brass-500 tabular" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="font-display text-xl font-semibold">{{ $title }}</h3>
                                <p class="mt-1.5 max-w-lg leading-relaxed text-ink/75">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="lg:col-span-5">
                <div class="overflow-hidden rounded-[4px] bg-white shadow-[0_18px_50px_-30px_rgba(21,19,15,0.5)]">
                    <x-photo src="images/site/inkoop" alt="Achterkant van een blauwe Volkswagen met kentekenplaat van Autobedrijf Rijswijk" sizes="(min-width: 1024px) 32rem, 90vw" class="aspect-[16/9] w-full object-cover" />
                    <div class="p-6 sm:p-7">
                        <h3 class="font-display text-lg font-semibold">Neem dit mee</h3>
                        <ul class="mt-4 space-y-2.5 text-ink/80">
                            @foreach (['Kentekencard en tenaamstellingscode', 'Je identiteitsbewijs', 'Onderhoudsboekje en facturen', 'Alle sleutels', 'De tweede set banden, als je die hebt'] as $item)
                                <li class="flex gap-3"><x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-brass-500" /> {{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════ VERKOOP ═══════════ --}}
    <section id="verkoop" class="relative scroll-mt-16 lg:flex lg:min-h-[38rem] lg:items-center">
        <div class="aspect-[4/3] sm:aspect-[2/1] lg:absolute lg:inset-y-0 lg:left-0 lg:aspect-auto lg:w-1/2">
            <x-photo src="images/site/gle" alt="Zwarte Mercedes-Benz GLE voor de garagedeur van Autobedrijf Rijswijk" sizes="(min-width: 1024px) 50vw, 67vw" position="50% 60%" class="h-full w-full object-cover" />
        </div>
        <div class="container-x lg:grid lg:grid-cols-2">
            <div class="py-12 lg:col-start-2 lg:py-20 lg:pl-16">
                <h2 class="font-display text-3xl font-bold uppercase leading-[1.05] tracking-tight text-white sm:text-4xl">Een occasion kopen</h2>
                <p class="mt-4 max-w-lg leading-relaxed text-cream/75">Elke auto staat online met prijs, kilometerstand, uitrusting en foto's. In de showroom kun je hem bekijken en een proefrit maken. Dit zit bij de prijs in:</p>
                <ul class="mt-6 grid max-w-lg gap-x-8 gap-y-3 text-cream sm:grid-cols-2">
                    @foreach ([config('brand.trust.warranty_months') . ' maanden BOVAG-garantie', 'Nieuwe APK', 'Onderhoudsbeurt vooraf', 'Geen afleverkosten'] as $item)
                        <li class="flex gap-3"><x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-brass-400" /> {{ $item }}</li>
                    @endforeach
                </ul>
                <div class="mt-8 flex max-w-lg flex-wrap gap-2">
                    @foreach (array_slice($stock, 0, 5) as $brand => $count)
                        <a href="{{ route('cars.index', ['brand' => $brand]) }}" class="filter-chip border-hairline text-cream/85 hover:border-brass-400/60 hover:text-white">{{ $brand }} <span class="text-cream/55 tabular">{{ $count }}</span></a>
                    @endforeach
                </div>
                <a href="{{ route('cars.index') }}" class="btn btn-primary mt-6">Bekijk alle {{ array_sum($stock) }} auto's <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
        </div>
    </section>

    {{-- ═══════════ ZOEKOPDRACHT + AANKOOP ═══════════ --}}
    <section class="grid gap-px border-y border-hairline bg-hairline md:grid-cols-2">
        @foreach ([
            ['zoekopdracht', 'Wij zoeken je auto', 'Staat hij er niet tussen? Geef merk, uitvoering en budget door. We zoeken via ons netwerk en bellen je als we hem vinden.', 'Plaats een zoekopdracht', 'images/site/cayenne-interieur', '40% 50%'],
            ['aankoop', 'Hulp bij een auto van een ander', 'Een auto gezien bij een andere aanbieder? Stuur de advertentie. We kijken met je mee voordat je tekent.', 'Vraag aankoopbegeleiding', 'images/site/vw-specialist', '60% 40%'],
        ] as [$type, $title, $text, $cta, $photo, $position])
            <a id="{{ $type }}" href="{{ $form($type) }}" @click.prevent="$store.lead.start('{{ $type }}')" x-data
               class="group relative flex min-h-[26rem] scroll-mt-16 items-end overflow-hidden bg-ink focus-visible:ring-inset focus-visible:ring-offset-0 lg:min-h-[32rem]">
                <x-photo :src="$photo" alt="" sizes="(min-width: 768px) 50vw, 67vw" :position="$position"
                         class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 ease-premium motion-reduce:transition-none [@media(hover:hover)]:group-hover:scale-[1.02]" />
                <span class="absolute inset-0 bg-gradient-to-t from-ink via-ink/75 to-ink/10" aria-hidden="true"></span>
                <span class="relative block p-6 sm:p-10">
                    <span role="heading" aria-level="2" class="block font-display text-3xl font-bold uppercase leading-[1.05] tracking-tight text-white">{{ $title }}</span>
                    <span class="mt-3 block max-w-md leading-relaxed text-cream/85">{{ $text }}</span>
                    <span class="mt-5 inline-flex items-center gap-2 font-medium text-white underline decoration-brass-500 decoration-2 underline-offset-8">{{ $cta }} <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-200 ease-out group-hover:translate-x-1" /></span>
                </span>
            </a>
        @endforeach
    </section>

    {{-- ═══════════ FORMULIER ═══════════ --}}
    <section class="container-x grid gap-12 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
        <div class="lg:col-span-7">
            <x-lead-form type="zoekopdracht" :title="$copy['zoekopdracht']['title']" :intro="$copy['zoekopdracht']['intro']" :copy="$copy" />
        </div>
        <x-direct-contact class="lg:col-span-5" />
    </section>
</x-layouts.public>
