<x-layouts.public title="Aanbod" :description="'Het volledige aanbod geselecteerde occasions van ' . config('app.name') . ' · filter op merk, brandstof, prijs en bouwjaar.'">
<div x-data="carCatalog({
        priceMin: {{ $priceMin }}, priceMax: {{ $priceMax }},
        yearMin: {{ $yearMin }}, yearMax: {{ $yearMax }},
        total: {{ $total }}, perPage: {{ $perPage }}
     })">
    @push('head')
        {{-- Zonder JavaScript is er geen "Toon meer"-knop: dan alle kaarten tonen. --}}
        <noscript><style>[data-car]{display:grid!important}@media(min-width:640px){[data-car]{display:block!important}}</style></noscript>
    @endpush

    {{-- Paginakop --}}
    <section class="border-b border-hairline">
        {{-- Telefoon: compacte kop, zodat de eerste auto al op het eerste scherm begint. --}}
        <div class="container-x py-7 sm:py-8 lg:py-9">
            <h1 class="max-w-3xl font-display text-3xl font-bold uppercase leading-[1.02] tracking-tight text-cream sm:text-5xl">
                Ons volledige aanbod
            </h1>
            <p class="mt-3 hidden max-w-2xl leading-relaxed text-cream/70 sm:block">
                Elke auto met BOVAG-garantie en nieuwe APK. Geen afleverkosten,
                inruil en financiering mogelijk. Filter op wat voor jou telt.
            </p>

            {{-- Live telling als fijne meta-regel, geen los "hero-getal" --}}
            <div class="mt-3 flex items-center gap-3 text-sm text-cream/70 sm:mt-4">
                <span class="inline-flex items-baseline gap-1.5">
                    {{-- Tekst staat al in de HTML: anders verspringt de pagina zodra Alpine start. --}}
                    <span class="text-lg font-bold text-cream tabular" x-text="count">{{ $total }}</span>
                    <span x-text="count === 1 ? 'auto' : 'auto\'s'">{{ $total === 1 ? 'auto' : "auto's" }}</span>
                </span>
                <span class="h-1 w-1 rounded-full bg-brass-500"></span>
                <span x-show="!hasActiveFilters">op voorraad</span>
                <span x-show="hasActiveFilters" x-cloak class="text-brass-300">gefilterd</span>
            </div>
        </div>
    </section>

    {{-- Mobiele actiebalk (sticky) --}}
    <div class="sticky top-[4.5rem] z-30 border-b border-hairline bg-ink/85 backdrop-blur-lg lg:hidden">
        <div class="container-x flex items-center gap-3 py-3">
            <button @click="openDrawer()" type="button" class="btn btn-outline shrink-0 gap-1 px-3">
                <x-icon name="sliders" class="h-4 w-4" /> Filters
                <span x-show="activeCount>0" x-text="activeCount"
                      class="ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brass-500 px-1 text-[0.7rem] font-bold text-cream"></span>
            </button>
            <div class="min-w-0 flex-1">
                @include('cars.partials.sort-dropdown')
            </div>
        </div>
    </div>

    <div class="container-x grid gap-8 pb-16 pt-8 lg:pb-24 lg:grid-cols-[260px_1fr] lg:gap-10">
        {{-- Sidebar (desktop) --}}
        <aside class="hidden lg:block">
            {{-- Hoger dan een laptopscherm: eigen schuifbalk, anders zijn prijs en bouwjaar onbereikbaar tot onderaan de pagina. --}}
            <div class="scroll-thin sticky top-[5.5rem] -ml-2 -mr-4 max-h-[calc(100vh-6.5rem)] overflow-y-auto pb-3 pl-2 pr-4 pt-2">
                <div class="mb-5 flex items-center justify-between">
                    <span class="flex items-center gap-2 text-sm text-cream/70">
                        <x-icon name="sliders" class="h-4 w-4 text-brass-500" /> Filters
                    </span>
                    <button @click="reset()" x-show="hasActiveFilters" x-cloak type="button"
                            class="text-xs font-medium text-brass-300 hover:text-brass-200">
                        Wissen
                    </button>
                </div>
                @include('cars.partials.filters', ['idp' => 'zijbalk'])
            </div>
        </aside>

        {{-- Resultaten --}}
        <div>
            {{-- Actieve filter-chips + sorteren (desktop) --}}
            <div class="flex flex-wrap items-center justify-between gap-3 lg:mb-6">
                <div class="flex flex-wrap items-center gap-2 max-lg:mb-6" x-show="chips.length" x-cloak>
                    <template x-for="chip in chips" :key="chip.k">
                        <button @click="removeChip(chip.k)" type="button"
                                class="group inline-flex items-center gap-1.5 rounded-[3px] border border-hairline bg-graphite-700 px-2.5 py-1 text-xs text-cream/70 transition hover:border-brass-500/50 hover:text-cream">
                            <span x-text="chip.label"></span>
                            <x-icon name="x" class="h-3 w-3 text-cream/70 transition group-hover:text-brass-300" />
                        </button>
                    </template>
                    <button @click="reset()" type="button" class="text-xs font-medium text-cream/70 hover:text-brass-300">
                        Alles wissen
                    </button>
                </div>

                <div class="ml-auto hidden w-64 lg:block">
                    @include('cars.partials.sort-dropdown')
                </div>
            </div>

            {{-- Grid met alle kaarten (Alpine toont/sorteert client-side) --}}
            <h2 class="sr-only">Occasions</h2>
            {{-- x-ignore: de kaarten hebben zelf geen Alpine; zo hoeft Alpine er niet 2000 elementen af te lopen. --}}
            <div x-ignore data-car-grid class="grid gap-y-5 sm:grid-cols-2 sm:gap-x-6 sm:gap-y-10 xl:grid-cols-3">
                {!! $grid !!}
            </div>

            <div x-show="remaining > 0" x-cloak class="mt-10 flex justify-center">
                <button @click="showMore()" type="button" class="btn btn-outline w-full sm:w-auto">
                    Toon meer auto's <span class="tabular text-cream/60" x-text="'(' + remaining + ')'"></span>
                </button>
            </div>

            {{-- Nette empty state --}}
            <div x-show="count === 0" x-cloak class="flex flex-col items-center justify-center border border-dashed border-hairline px-6 py-20 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full border border-hairline text-cream/70">
                    <x-icon name="search" class="h-6 w-6" />
                </span>
                <h3 class="mt-5 font-display text-xl font-semibold text-cream">Geen auto's gevonden</h3>
                <p class="mt-2 max-w-sm text-sm text-cream/65" x-show="hasActiveFilters">
                    Er zijn geen auto's die aan deze filters voldoen. Probeer de prijs- of
                    bouwjaargrenzen te verruimen, of wis een filter.
                </p>
                <button @click="reset()" x-show="hasActiveFilters" type="button" class="btn btn-primary mt-6">Filters wissen</button>
                <a href="{{ route('diensten', ['onderwerp' => 'zoekopdracht']) }}#contact" class="btn btn-outline mt-3">Laat ons hem zoeken</a>
            </div>
        </div>
    </div>

    {{-- Mobiele filter-drawer (bottom sheet) --}}
    {{-- Pas opbouwen bij de eerste keer openen: scheelt een telefoon een heel tweede filterpaneel bij het laden. --}}
    <template x-if="drawerReady">
    {{-- overflow-clip, niet hidden: anders schuift de browser het venster op om een veld in de nog dichte lade te tonen. --}}
    <dialog x-ref="drawer" aria-label="Filters" @cancel.prevent="closeDrawer()"
            class="fixed inset-0 m-0 h-full max-h-none w-full max-w-none overflow-clip border-0 bg-transparent p-0 text-cream backdrop:bg-transparent focus-visible:ring-0 focus-visible:ring-offset-0">
        <div :class="drawerOpen ? 'opacity-100 duration-200' : 'opacity-0 duration-150'"
             class="absolute inset-0 bg-scrim/55 backdrop-blur-sm transition-opacity ease-out" @click="closeDrawer()"></div>

        {{-- Ook met de vinger naar beneden te vegen (dragStart e.v. in car-catalog.js). --}}
        <div x-ref="sheet" :class="drawerOpen ? 'translate-y-0 duration-300 ease-premium' : 'translate-y-full duration-200 ease-out'"
             @touchstart.passive="dragStart($event)" @touchmove="dragMove($event)" @touchend="dragEnd()" @touchcancel="dragEnd(true)"
             class="absolute inset-x-0 bottom-0 flex max-h-[88dvh] min-w-0 flex-col transition-transform motion-reduce:transition-none overflow-hidden rounded-t-2xl border-t border-hairline bg-graphite-800">
            <div class="relative flex shrink-0 touch-none items-center justify-between border-b border-hairline px-5 py-4">
                <span class="absolute left-1/2 top-2 h-1 w-9 -translate-x-1/2 rounded-full bg-cream/30" aria-hidden="true"></span>
                <span class="flex items-center gap-2 text-sm text-cream/80">
                    <x-icon name="sliders" class="h-4 w-4 text-brass-500" /> Filters
                </span>
                <button @click="closeDrawer()" type="button" aria-label="Filters sluiten" class="btn btn-ghost -mr-2"><x-icon name="x" class="h-5 w-5" /></button>
            </div>
            <div x-ref="drawerBody" class="min-h-0 overflow-y-auto overscroll-contain px-5 py-6">
                @include('cars.partials.filters', ['idp' => 'lade'])
            </div>
            <div class="flex shrink-0 items-center gap-3 border-t border-hairline px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                <button @click="reset()" type="button" class="btn btn-outline shrink-0 px-3" x-show="hasActiveFilters">Wissen</button>
                <button @click="closeDrawer()" type="button" class="btn btn-primary min-w-0 flex-1 gap-1 px-3">
                    Toon <span x-text="count"></span> <span x-text="count === 1 ? 'auto' : 'auto\'s'"></span>
                </button>
            </div>
        </div>
    </dialog>
    </template>
</div>
</x-layouts.public>
