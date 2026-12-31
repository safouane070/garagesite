@php
    $lease = config('brand.finance.lease');
    $proposal = route('contact', ['onderwerp' => 'financiering']) . '#contact';
    // ?prijs= komt van een autopagina: de rekenhulp begint dan met die auto.
    $maxAmount = max(100000, (int) ceil(max([0, ...$prices]) / 500) * 500);
    $asked = request()->query('prijs');
    $amount = is_string($asked) && ctype_digit($asked) ? min(max((int) $asked, $lease['min_price']), $maxAmount) : 20000;
    $example = new \App\Models\Car(['price' => $amount]);
    $rate = str_replace('.', ',', (string) $example->leaseRate());
    $euro = fn ($n) => '€ ' . number_format($n, 0, ',', '.');
    $total = $example->monthlyFrom() * $lease['months'] + $example->leaseClosing();
@endphp

<x-layouts.public title="Financial Lease"
    description="Financial lease voor ondernemers bij Autobedrijf Rijswijk: vaste maandlasten, de auto op jouw naam. Bekijk occasions met hun maandbedrag.">

    {{-- Kop zegt wat het is en voor wie; de actie staat er meteen onder (niet pas halverwege). --}}
    <x-page-hero title="Financial lease voor ondernemers"
        intro="Rijd de auto op jouw naam en betaal hem in vaste maandbedragen. Alleen zakelijk: voor ondernemers en zzp'ers met een KvK-inschrijving."
        image="images/site/cayenne-interieur" alt="Stuur en dashboard van een Porsche Cayenne uit het aanbod" position="35% 50%">
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ $proposal }}" class="btn btn-primary">Vraag een voorstel aan <x-icon name="arrow-right" class="h-4 w-4" /></a>
            <a href="#rekenen" class="btn btn-outline">Bereken je maandbedrag</a>
        </div>
    </x-page-hero>

    {{-- ═══════════ REKENHULP ═══════════
         Zelfde rekenregels als de calculator van de leasepartner (Car::monthlyFrom). De HTML bevat al
         een kloppend voorbeeld; zonder JavaScript blijft dat gewoon staan. --}}
    <section id="rekenen" class="band-light scroll-mt-16"
             x-data="leaseCalculator({ amount: {{ $amount }}, rates: {{ json_encode(array_map(null, array_keys($lease['rates']), $lease['rates'])) }}, closingPct: {{ $lease['closing_pct'] }}, months: {{ $lease['months'] }}, prices: @js($prices) })">
        <div class="container-x grid gap-12 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
            <div class="lg:col-span-7">
                <h2 class="h-section">Bereken je maandbedrag</h2>

                <div class="mt-10 space-y-8">
                    <div>
                        <div class="flex items-baseline justify-between gap-4">
                            <label for="lease-amount" class="font-medium">Prijs van de auto, excl. btw</label>
                            <output for="lease-amount" class="font-display text-xl font-bold tabular" x-text="euro(amount)">{{ $euro($amount) }}</output>
                        </div>
                        <input id="lease-amount" type="range" min="{{ $lease['min_price'] }}" max="{{ $maxAmount }}" step="500" value="{{ $amount }}" x-model.number="amount" :aria-valuetext="euro(amount)" class="slider mt-1">
                    </div>
                    <div>
                        <div class="flex items-baseline justify-between gap-4">
                            <label for="lease-down" class="font-medium">Aanbetaling of inruil</label>
                            <output for="lease-down" class="font-display text-xl font-bold tabular" x-text="euro(deposit)">€ 0</output>
                        </div>
                        <input id="lease-down" type="range" min="0" :max="maxDown" max="10000" step="500" value="0" x-model.number="down" :aria-valuetext="euro(deposit)" class="slider mt-1">
                    </div>
                    <fieldset>
                        <legend class="font-medium">Looptijd in maanden</legend>
                        <div class="mt-3 grid max-w-md grid-cols-4 gap-2">
                            @foreach ([36, 48, 60, 72] as $m)
                                <label class="cursor-pointer">
                                    <input type="radio" name="looptijd" value="{{ $m }}" x-model.number="months" @checked($m === $lease['months']) class="peer sr-only">
                                    <span class="flex h-12 items-center justify-center rounded-[3px] border border-ink/25 font-medium tabular transition-[color,background-color,border-color,transform] duration-150 ease-out hover:border-ink/60 active:scale-[0.97] peer-checked:border-ink peer-checked:bg-ink peer-checked:text-cream peer-focus-visible:ring-2 peer-focus-visible:ring-brass-500 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-cream">{{ $m }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="rounded-[4px] bg-ink p-6 text-cream sm:p-8">
                    <p class="text-sm text-cream/70">Leasebedrag <span x-text="euro(financed)">{{ $euro($amount) }}</span></p>
                    <p class="mt-2 font-display text-5xl font-bold tracking-tight text-white tabular sm:text-6xl" aria-live="polite"><span x-text="euro(monthly)">{{ $euro($example->monthlyFrom()) }}</span> <span class="text-2xl font-semibold text-cream/70">p/m</span></p>
                    <dl class="mt-6 space-y-2.5 border-t border-hairline pt-5 text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-cream/70">Slottermijn aan het einde</dt><dd class="tabular" x-text="euro(closing)">{{ $euro($example->leaseClosing()) }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-cream/70">Rente per jaar</dt><dd class="tabular">ca. <span x-text="percent(rate)">{{ $rate }}%</span></dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-cream/70">Totaal betaald na <span x-text="months">{{ $lease['months'] }}</span> maanden</dt><dd class="tabular" x-text="euro(total)">{{ $euro($total) }}</dd></div>
                    </dl>
                    <a href="{{ $proposal }}" class="btn btn-primary mt-7 min-h-12 w-full">Vraag een voorstel aan <x-icon name="arrow-right" class="h-4 w-4" /></a>
                    <a href="{{ route('cars.index') }}" :href="'{{ route('cars.index') }}?price_max=' + amount" class="btn btn-outline mt-3 min-h-12 w-full">
                        <span x-text="inStock ? `Bekijk ${inStock} auto's tot ${euro(amount)}` : 'Bekijk het aanbod'">Bekijk het aanbod</span>
                    </a>
                    <p class="mt-5 text-xs leading-relaxed text-cream/60">
                        Rekenvoorbeeld bij <span x-text="percent(rate)">{{ $rate }}%</span> rente, bedragen excl. btw. Indicatie volgens de rekenregels van onze leasepartner
                        <a href="https://www.financiallease.nl/dealer/calculator?calculator_id={{ $lease['calculator_id'] }}" target="_blank" rel="noopener" class="underline underline-offset-2 hover:text-white">FinancialLease.nl</a>; je persoonlijke voorstel kan afwijken.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════ VERGELIJKING ═══════════ --}}
    <section class="container-x py-16 lg:py-24">
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-16">
            <div class="lg:col-span-4">
                <h2 class="h-section text-white">Financial of operational?</h2>
                <p class="mt-4 leading-relaxed text-cream/75">Bij financial lease koop je de auto en betaal je in termijnen. Bij operational lease huur je hem. Wij bieden financial lease aan.</p>
            </div>
            <table class="w-full table-fixed border-collapse [overflow-wrap:anywhere] text-left text-[0.8125rem] min-[400px]:text-sm sm:text-base lg:col-span-8">
                <thead>
                    <tr class="border-b border-cream/30 align-bottom">
                        <td class="w-[31%] pb-3 sm:w-1/4"></td>
                        <th scope="col" class="w-[32%] pb-3 pr-3 font-display text-base sm:w-[37%] sm:pr-4 sm:text-lg font-semibold text-white">Financial</th>
                        <th scope="col" class="pb-3 font-display text-base sm:text-lg font-semibold text-cream/70">Operational</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ([
                        ['Kenteken', 'Op jouw naam', 'Op naam van het leasebedrijf'],
                        ['Na afloop', 'De auto is van jou', 'Je levert hem in'],
                        ['Onderhoud en verzekering', 'Regel je zelf', 'Zit meestal in het maandbedrag'],
                        ['Kilometers', 'Zoveel je wilt', 'Vast aantal per jaar'],
                        ['Aftrekbaar', 'Doorgaans rente en afschrijving', 'Doorgaans het maandbedrag'],
                    ] as [$label, $financial, $operational])
                        <tr class="border-b border-hairline align-top">
                            <th scope="row" class="py-4 pr-3 font-normal text-cream/60 sm:pr-4">{{ $label }}</th>
                            <td class="py-4 pr-3 font-medium text-cream sm:pr-4">{{ $financial }}</td>
                            <td class="py-4 text-cream/65">{{ $operational }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Eigen voorraad met maandbedrag. Was een widget van de partner: op een telefoon een
         scroll-val, blauwe vreemde UI, en "Bekijk deal" stuurde de klant weg van de dealer. --}}
    @if ($leaseCars !== '')
        <section id="lease-aanbod" class="border-t border-hairline">
            <div class="container-x scroll-mt-24 py-16 lg:py-24">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 class="h-section text-white">Direct te leasen</h2>
                    <a href="{{ route('cars.index') }}" class="group inline-flex items-center gap-2 py-3 text-sm text-cream/70 transition-colors hover:text-brass-300">
                        Alle auto's met leaseprijs <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-200 ease-out group-hover:translate-x-0.5" />
                    </a>
                </div>
                <div class="car-rail mt-6 sm:mt-8 lg:grid-cols-3">{!! $leaseCars !!}</div>
            </div>
        </section>
    @endif

    {{-- Antwoorden volgen de uitleg van de leasepartner zelf; geen eigen beloftes. --}}
    <section class="border-t border-hairline bg-graphite-800">
        <div class="container-x grid gap-10 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
            <div class="lg:col-span-4">
                <h2 class="h-section text-white">Veelgestelde vragen</h2>
                <p class="mt-4 leading-relaxed text-cream/75">Staat je vraag er niet bij? Bel ons, dan leggen we het uit.</p>
                <x-open-status class="mt-5" />
                <a href="tel:{{ config('brand.contact.phone_href') }}" class="btn btn-outline mt-5"><x-icon name="phone" class="h-4 w-4" /> {{ config('brand.contact.phone') }}</a>
            </div>
            <div class="divide-y divide-hairline border-y border-hairline lg:col-span-8">
                @foreach ([
                    ['Kan ik als particulier financial lease afsluiten?', 'Nee, financial lease is bedoeld voor ondernemers, starters en zzp\'ers. Ben je particulier? Bel of app ons, dan kijken we samen wat er wel kan.'],
                    ['Wat is een slottermijn?', 'Het vaste restbedrag dat je aan het einde van het contract in één keer betaalt. Je lost het niet maandelijks af, maar betaalt er wel rente over. Hoe hoger de slottermijn, hoe lager je maandbedrag; vaak kies je hem rond de verwachte inruilwaarde.'],
                    ['Kan ik eerder aflossen of de auto tussentijds inruilen?', 'Ja, volgens onze leasepartner kan dat. Vraag bij je voorstel naar de voorwaarden.'],
                    ['Hoe zit het met de btw?', 'Je least hoogstens de prijs exclusief btw. De btw betaal je zelf of verreken je met je inruilauto; als ondernemer vorder je die terug bij de Belastingdienst.'],
                ] as [$question, $answer])
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-display text-lg font-semibold text-cream transition-colors hover:text-white [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <x-icon name="chevron-down" class="h-5 w-5 shrink-0 text-cream/60 transition-transform duration-200 ease-out group-open:rotate-180 motion-reduce:transition-none" />
                        </summary>
                        <p class="max-w-2xl pb-6 leading-relaxed text-cream/75">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.public>
