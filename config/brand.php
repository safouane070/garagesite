<?php

/*
|--------------------------------------------------------------------------
| Merk- en contactgegevens
|--------------------------------------------------------------------------
|
| Eén bron van waarheid voor alles wat over de showroom zelf gaat: contact,
| openingsuren, het huisstijl-accent en de vertrouwenscijfers. Views, de
| seeder en de sitemap lezen hier uit, zodat de eigenaar dit op één plek
| aanpast in plaats van verspreid door de blade-bestanden.
|
| De waarden hieronder zijn de ECHTE gegevens van de zaak (contact, uren,
| Google-score 4,8 · 286 reviews, FinancialLease-feed). Verandert er iets bij
| de zaak, dan hier bijwerken — of via de BRAND_*-keys in .env.
|
*/

return [
    // Het herkenbare accent. Zelfde waarde als brass.500 in tailwind.config.js
    // en de --brass CSS-variabele; hier voor server-side SVG-placeholders.
    'accent' => env('BRAND_ACCENT', '#D90429'),

    'contact' => [
        // Weergavevorm en tel:-vorm (zonder spaties) apart, zodat het nummer
        // netjes toont én klikbaar blijft.
        'phone' => env('BRAND_PHONE', '085 130 40 58'),
        'phone_href' => env('BRAND_PHONE_HREF', '+31851304058'),

        // Tweede (mobiele) nummer.
        'mobile' => env('BRAND_MOBILE', '06 4467 48 48'),
        'mobile_href' => env('BRAND_MOBILE_HREF', '+31644674848'),

        // WhatsApp: alleen cijfers met landcode (voor wa.me/…).
        'whatsapp' => env('BRAND_WHATSAPP', '31611565177'),

        'email' => env('BRAND_EMAIL', 'info@autobedrijfrijswijk.nl'),
        'address' => env('BRAND_ADDRESS', 'Poldermeesterstraat 16, 2288 GV Rijswijk'),
        'city' => env('BRAND_CITY', 'Rijswijk'),

        // Korte samenvatting (footer-regel) + gedetailleerd per dag (contactpagina).
        'hours' => env('BRAND_HOURS', 'Ma–Za · 09:00–18:00'),
    ],

    // Openingstijden per dag. Losse "note" voor de "bel even vooraf"-melding.
    'opening_hours' => [
        'note' => 'Bel altijd even voordat je langskomt, dan maken we tijd voor je vrij.',
        'days' => [
            // weekdays (1 = maandag) en hours voeden "Nu open" op de contactpagina; value is de tekst ernaast.
            ['label' => 'Maandag t/m vrijdag', 'value' => '09:00 – 18:00', 'weekdays' => [1, 2, 3, 4, 5], 'hours' => ['09:00', '18:00']],
            ['label' => 'Zaterdag',            'value' => '09:00 – 18:00', 'weekdays' => [6], 'hours' => ['09:00', '18:00']],
            ['label' => 'Zondag',              'value' => 'Op afspraak', 'weekdays' => [7], 'hours' => null],
        ],
        // Afwijkende dagen: datum => [open, dicht], of null voor gesloten. Verschijnen twee weken
        // vooraf op de contactpagina. Bron: de melding bovenaan autobedrijfrijswijk.nl (29 dec 2026).
        'special' => [
            '2026-12-31' => ['09:30', '18:00'],
            '2027-01-01' => ['12:00', '18:00'],
        ],
    ],

    // Cijfers die de zaak zelf op autobedrijfrijswijk.nl noemt (29 dec 2026).
    'about' => ['cars_sold' => 1200, 'years' => 8],

    'social' => [
        'Instagram' => 'https://www.instagram.com/autobedrijfrijswijk/',
        'Facebook' => 'https://www.facebook.com/autobedrijfrijswijk',
    ],

    // Google Maps: de zoekopdracht voor de "route"-knop en de embed-kaart.
    'maps' => [
        'query' => env('BRAND_MAPS_QUERY', 'Autobedrijf Rijswijk, Poldermeesterstraat 16, 2288 GV Rijswijk'),
    ],

    // Cijfers die als belofte op de site staan. Config i.p.v. losse tekst,
    // zodat ze kloppen én centraal aanpasbaar zijn.
    'trust' => [
        'inspection_points' => (int) env('BRAND_INSPECTION_POINTS', 40),
        'warranty_months' => (int) env('BRAND_WARRANTY_MONTHS', 12),
    ],

    // Echte Google-reviews (score + aantal zoals op het Google Bedrijfsprofiel
    // van de zaak). Werk deze bij wanneer Google het aantal aanpast, en vul de
    // exacte review-URL in (Google Bedrijfsprofiel → "Reviews delen").
    'reviews' => [
        'rating' => (float) env('BRAND_REVIEW_RATING', 4.8),
        'count' => (int) env('BRAND_REVIEW_COUNT', 286),
        // Echte Google-bedrijfslink (CID van het Google-profiel — opent de zaak
        // met reviews). Stand op 29 dec 2026: 4,8 · 286 reviews.
        'url' => env('BRAND_REVIEW_URL', 'https://www.google.com/maps?cid=12874092222779176954'),
        // Publieke Trustindex-widget-ID van de zaak — databron voor
        // `php artisan reviews:fetch`, dat de echte reviews ophaalt en cachet.
        // Niet in de HTML embed (we tonen ze in eigen stijl), puur als bron.
        'trustindex_widget_id' => env('BRAND_TRUSTINDEX_WIDGET', 'd143df026f54805b969687b3cea'),
        // Niet tonen op de site (naam zoals op Google). Echte reviews, maar ze komen
        // over als nep: "Gemeente Den Haag" die een G63 kocht.
        'hidden' => ['Gemeente Den Haag'],
        // Reviews die een andere dealer bij naam noemen ("Van Rijswijk" is een
        // concurrent in Den Haag): echt, maar verwarrend op onze site.
        'hidden_text' => ['van rijswijk'],
    ],

    // Financial lease loopt via onze leasepartner FinancialLease.nl.
    'finance' => [
        // "Vanaf"-maandbedrag op kaart en detailpagina. Dit zijn de standaardwaarden
        // van de calculator van de leasepartner zelf (financiallease.nl/dealer/calculator,
        // calculator_id 1262): 72 mnd, geen aanbetaling, slottermijn 15% van de prijs (bij 72
        // maanden ook hun maximum). Rente teruggerekend uit hun bedragen van 31 dec 2026, tot op
        // de cent gelijk (zie CarPricingTest). Veranderen ze hun rente, pas dan 'rates' aan.
        'lease' => [
            'calculator_id' => env('BRAND_FL_CALCULATOR_ID', '1262'),
            'months' => 72,
            // Nominale jaarrente in %, vanaf dit leasebedrag (prijs min aanbetaling).
            'rates' => [0 => 10.99, 25000 => 9.99],
            'closing_pct' => 15,     // slottermijn in % van de prijs
            'min_price' => 7500,     // daaronder geen lease-indicatie
            // FinancialLease.nl biedt tweedehands auto's "tussen de 0 en 12 jaar oud" aan
            // (financiallease.nl/financial-lease-a-z, nov 2026); ouder: geen lease-indicatie.
            'max_age' => 12,
        ],
    ],

    // Echte Google-reviews van het bedrijfsprofiel van de zaak (naam, score en
    // tekst van Google; alleen kennelijke typefouten en emoji opgeschoond, niets
    // verzonnen). Dit is dezelfde bron die hun eigen site via Trustindex toont —
    // hier in de eigen huisstijl. Bijwerken = deze lijst vervangen door de
    // nieuwste reviews van het Google-profiel.
    'testimonials' => [
        ['name' => 'Enis Aliov', 'rating' => 5, 'text' => 'Vorige maand een Tesla Model 3 gekocht bij Autobedrijf Rijswijk. Alles is eerlijk en netjes nagekomen, precies zoals afgesproken. Inmiddels een heerlijke vakantie achter de rug met de Tesla, zonder ook maar één probleem. Top service en zeker een aanrader!'],
        ['name' => 'Martijn Jellema', 'rating' => 5, 'text' => 'Gewoon goed bedrijf, heb hier een super mooie T-Roc gekocht van 2022, super blij mee. Zou dit bedrijf zeker aanraden aan wie een leuke occasion zoekt, want ze hebben van alles staan.'],
        ['name' => 'Seko 1907', 'rating' => 5, 'text' => 'Hele mooie GLC 400e gekocht. Vanaf \'t begin tot einde goed geholpen. Ceasar en Dennis hebben passie voor auto\'s, denken keurig netjes mee en zijn zeer vriendelijk! Ga zo door heren.'],
        ['name' => 'MBM Bouwservice B.V.', 'rating' => 5, 'text' => 'De heren hebben mij zo goed geholpen, vriendelijk en servicegericht. Ik was niet van plan om iets te kopen, meer oriënterend. 6 maanden later besloot ik toch een auto te kopen voor mijn dochter. Ik wist precies waar ik moest zijn. Dankjewel Dennis.'],
        ['name' => 'Joze Marbus', 'rating' => 4, 'text' => 'Zeer vriendelijke ontvangst, heeft alle tijd genomen voor de uitleg. Nette inruilprijs. Kortom een fijne deal en tevreden met de aankoop.'],
        ['name' => 'Murat Altuntas', 'rating' => 5, 'text' => 'Aardige heren! Dennis en Ceasar toppers.'],
    ],

    // Foutbewaking: wie krijgt een mail bij een fout in productie (App\Support\ErrorAlert).
    'alerts' => [
        'error_email' => env('ERROR_ALERT_EMAIL'),
    ],

    // Wettelijk verplicht op de website van een bedrijf (Handelsregisterwet):
    // KvK-nummer en btw-nummer, in de footer. Geverifieerd op 2026-09-23: KvK via
    // het BOVAG-ledenregister, btw via EU VIES (op naam + adres van de zaak).
    // (De oude site toont het btw-nummer ten onrechte als "KvK".)
    'company' => [
        'legal_name' => env('BRAND_LEGAL_NAME', 'BS Rijswijk Automotive B.V.'),
        'kvk' => env('BRAND_KVK', '95760733'),
        'vat' => env('BRAND_VAT', 'NL867282368B01'),
    ],

    // Bezoekersstatistiek zonder cookies (Plausible, of zelf gehost via PLAUSIBLE_SCRIPT).
    // Leeg = uit. Het script en de CSP-uitzondering verschijnen pas als het domein gezet is.
    'analytics' => [
        'plausible_domain' => env('PLAUSIBLE_DOMAIN'),
        'plausible_script' => env('PLAUSIBLE_SCRIPT', 'https://plausible.io/js/script.js'),
    ],

    // Bron voor `cars:sync`: de WordPress-site waar de voorraad nu op staat.
    // Vervangt déze site straks het domein, dan moet de WordPress-site op een
    // ander adres blijven draaien (bv. een subdomein) of de sync uit (leeg laten).
    'dealer_site_url' => env('DEALER_SITE_URL', 'https://autobedrijfrijswijk.nl'),

    // Bron voor `cars:enrich`: het Marktplaats-profiel van de dealer. Daar staan per auto
    // vermogen, verbruik, APK, energielabel, eigenaren, gewicht enz. Leeg = verrijking uit.
    'marktplaats_seller' => env('MARKTPLAATS_SELLER', '/u/bs-autobedrijf-rijswijk/40360814'),

    // Wanneer de sync draait (cron-notatie) en hoeveel foto's per auto (0 = alle).
    // Productie: dagelijks 06:00 met de volledige galerij. De demo: elk uur, 12 foto's.
    'sync' => [
        'cron' => env('SYNC_CRON', '0 6 * * *'),
        'max_photos' => (int) env('SYNC_MAX_PHOTOS', 0),
    ],

    // Render-preview: wel opslaan in de inbox; geen klantbevestiging uit naam van de echte zaak.
    // E-mailmeldingen naar de eigenaar zijn apart instelbaar in de aanvragen-inbox.
    'demo' => (bool) env('BRAND_DEMO', false),
];
