<x-layouts.public title="Volkswagen Specialist"
    description="Volkswagen, Audi, SEAT, Cupra en Škoda bij Autobedrijf Rijswijk. Bekijk het aanbod per merk of plan een bezoek.">

    <x-page-hero title="De Volkswagen-specialist van Rijswijk"
        intro="Het grootste deel van onze voorraad komt uit de Volkswagen-groep. Die auto's kennen we van binnen en van buiten."
        image="images/site/vw-specialist" alt="Medewerker in een jas met het embleem Volkswagen Specialist" position="60% 40%">
        <a href="{{ route('cars.index', ['brand' => 'Volkswagen']) }}" class="btn btn-primary mt-8">Bekijk de Volkswagens <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </x-page-hero>

    @if ($tiles !== '')
        <section class="container-x py-16 lg:py-24">
            <h2 class="h-section text-white">Kies je merk</h2>
            <div class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">{!! $tiles !!}</div>
            @if ($missing)
                <p class="mt-6 text-cream/75">
                    Zoek je een {{ collect($missing)->join(', ', ' of ') }}? Die staat er nu niet.
                    <a href="{{ route('diensten', ['onderwerp' => 'zoekopdracht']) }}#contact" class="text-white underline decoration-brass-500 decoration-2 underline-offset-4 transition-colors hover:text-brass-300">Laat ons hem zoeken</a>
                </p>
            @endif
        </section>
    @endif

    <section class="band-light">
        <div class="container-x grid gap-10 py-16 lg:grid-cols-12 lg:gap-16 lg:py-24">
            <h2 class="h-section lg:col-span-5">Zelfde techniek, andere auto</h2>
            <div class="space-y-5 text-lg leading-relaxed text-ink/75 lg:col-span-7">
                <p>Een Golf, een Audi A3 en een Cupra Formentor delen veel motoren en onderdelen. Toch verschillen ze in uitvoering, onderhoud en gebruik. Wij leggen je uit welke bij jou past.</p>
                <p>Vraag gerust naar de onderhoudshistorie, de motor of de uitrusting van de auto die je op het oog hebt. Je krijgt hem mee met BOVAG-garantie, nieuwe APK en een onderhoudsbeurt.</p>
            </div>
        </div>
    </section>

    @if ($newest !== '')
        <section class="container-x py-16 lg:py-24">
            <h2 class="h-section text-white">Nieuwste Volkswagens</h2>
            <div class="car-rail car-rail-single mt-6 sm:mt-8">{!! $newest !!}</div>
        </section>
    @endif
</x-layouts.public>
