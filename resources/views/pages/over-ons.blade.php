@php $about = config('brand.about'); @endphp

<x-layouts.public title="Over ons"
    description="Volkswagen-, Audi- en premium occasions bij Autobedrijf Rijswijk. Bezoek onze showroom aan de Poldermeesterstraat in Rijswijk.">

    <x-page-hero title="Begonnen uit liefde voor auto's"
        intro="Autobedrijf Rijswijk ontstond uit vriendschap en een passie voor auto's. Vandaag staan er vooral Volkswagens, Audi's en andere Duitse merken voor de deur."
        image="images/site/q8" alt="Grijze Audi Q8 voor de showroom van Autobedrijf Rijswijk" position="50% 50%" />

    {{-- Cijfers als zin, niet als rij losse tellers. --}}
    <section class="band-light">
        <div class="container-x py-16 lg:py-28">
            <p class="max-w-5xl font-display text-3xl font-bold leading-[1.15] tracking-tight [text-wrap:balance] sm:text-4xl lg:text-[3.4rem] lg:leading-[1.08]">
                Ruim <span class="text-brass-500">{{ number_format($about['cars_sold'], 0, ',', '.') }} auto's</span> verkocht in meer dan {{ $about['years'] === 8 ? 'acht' : $about['years'] }} jaar. Van een Polo voor het eerste rijbewijs tot een RS Q8.
            </p>
            <div class="mt-10 grid gap-x-16 gap-y-6 text-lg leading-relaxed text-ink/75 lg:mt-14 lg:grid-cols-2">
                <p>Bij ons hoor je het hele verhaal van een auto: waar hij vandaan komt, wat eraan gedaan is en hoe we op de prijs komen. Je maakt een proefrit en we lopen samen de punten na die ertoe doen.</p>
                <p>Vinden we de juiste auto niet in onze eigen voorraad? Dan zoeken we via ons netwerk verder. En je oude auto kun je inruilen of gewoon aan ons verkopen.</p>
            </div>
        </div>
    </section>

    {{-- Eigen foto's, tot de rand. --}}
    <section class="grid grid-cols-2 gap-1.5 bg-ink py-1.5 lg:h-[40rem] lg:grid-cols-12 lg:grid-rows-2" aria-label="Foto's van de showroom">
        @foreach ([
            ['kantoor', 'Ontvangstruimte met het bord RDW erkend', 'col-span-2 aspect-[4/3] lg:col-span-6 lg:row-span-2', '(min-width: 1024px) 50vw, 100vw', '70% 60%'],
            ['vw-specialist', 'Medewerker in een jas met het embleem Volkswagen Specialist', 'aspect-square lg:col-span-3 lg:row-span-2', '(min-width: 1024px) 45vw, 60vw', '92% 50%'],
            ['golf-r', 'Zwarte Volkswagen Golf R naast het BOVAG-bord', 'aspect-square lg:col-span-3', '(min-width: 1024px) 28vw, 60vw', '60% 60%'],
            ['interieur', 'Interieur van een Audi RS3', 'max-lg:hidden lg:col-span-3', '(min-width: 1024px) 28vw, 1px', '60% 40%'],
        ] as [$name, $alt, $span, $sizes, $position])
            <div class="overflow-hidden lg:aspect-auto {{ $span }}">
                <x-photo src="images/site/{{ $name }}" :alt="$alt" :sizes="$sizes" :position="$position" class="h-full w-full object-cover" />
            </div>
        @endforeach
    </section>

    <section class="container-x grid gap-10 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
        <h2 class="font-display text-3xl font-bold uppercase leading-[1.05] tracking-tight text-white sm:text-4xl lg:col-span-4">Waar je op kunt rekenen</h2>
        <dl class="border-t border-hairline lg:col-span-8">
            @foreach ([
                ['BOVAG', config('brand.trust.warranty_months') . ' maanden garantie op je auto, volgens de voorwaarden van BOVAG.'],
                ['RDW erkend', 'Een erkend bedrijf bij de Rijksdienst voor het Wegverkeer.'],
                ['Volkswagen-specialist', 'De meeste auto\'s in onze voorraad komen van Volkswagen, Audi, SEAT en CUPRA. Die kennen we het best.'],
                ['Eén prijs', 'Geen afleverkosten achteraf. APK en een onderhoudsbeurt zitten erbij.'],
            ] as [$term, $text])
                <div class="grid gap-x-8 gap-y-1 border-b border-hairline py-5 sm:grid-cols-[minmax(0,14rem)_1fr]">
                    <dt class="font-display text-xl font-semibold text-cream">{{ $term }}</dt>
                    <dd class="leading-relaxed text-cream/75">{{ $text }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Echte klantstemmen: zij noemen de mensen achter de zaak. --}}
    <x-home.reviews class="border-t border-hairline" />

    <section class="border-t border-hairline bg-graphite-800">
        <div class="container-x flex flex-col gap-8 py-14 lg:flex-row lg:items-center lg:justify-between lg:py-20">
            <div>
                <h2 class="font-display text-3xl font-bold uppercase tracking-tight text-white sm:text-4xl">Kom een keer kijken</h2>
                <p class="mt-3 text-cream/75">{{ config('brand.contact.address') }}. Bel even vooraf, dan houden we tijd voor je vrij.</p>
                <x-open-status class="mt-4" />
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="tel:{{ config('brand.contact.phone_href') }}" class="btn btn-primary"><x-icon name="phone" class="h-4 w-4" /> {{ config('brand.contact.phone') }}</a>
                <a href="{{ route('contact') }}" class="btn btn-outline">Route en openingstijden</a>
            </div>
        </div>
    </section>
</x-layouts.public>
