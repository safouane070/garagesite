import Alpine from 'alpinejs';
import carCatalog from './components/car-catalog';
import gallery from './components/gallery';
import leaseCalculator from './components/lease-calculator';
import matchesSearch from './search';

window.Alpine = Alpine;

// Herbruikbare componenten (worden in Blade gebruikt via x-data="naam(...)").
Alpine.data('carCatalog', carCatalog);
Alpine.data('gallery', gallery);
Alpine.data('leaseCalculator', leaseCalculator);
Alpine.magic('search', () => matchesSearch);

// Gekozen onderwerp van het aanvraagformulier; de snelknoppen op de
// detailpagina zetten 'm, het formulier leest 'm.
Alpine.store('lead', {
    type: 'vraag',

    // Naar het formulier op dezelfde pagina, met onderwerp (en eventueel bericht) al ingevuld.
    start(type, message) {
        this.type = type;
        const field = document.getElementById('lead-message');
        if (message && field) field.value = message;
        document.getElementById('contact').scrollIntoView({
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
        document.getElementById('lead-name')?.focus({ preventScroll: true });
    },
});

Alpine.start();
