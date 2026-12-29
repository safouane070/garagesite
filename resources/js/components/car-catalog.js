import matchesSearch from '../search';

// Aanbodpagina: filteren en sorteren gebeurt client-side (instant, zonder
// page reload). De server rendert alle kaarten; dit component toont/verbergt
// en herordent ze, en houdt de filters in de URL (deelbare links).
// Per keer tonen we config.perPage kaarten: 102 kaarten onder elkaar = 50.000px scrollen op een telefoon.
// Eén keer aanmaken: toLocaleString() bouwt dit bij elke aanroep opnieuw op (traag op een telefoon).
const nl = new Intl.NumberFormat('nl-NL');

export default (config) => {
    // Bewust buiten de Alpine-state: de lijst verandert nooit, en Alpine zou anders elke
    // eigenschap van elke auto volgen (merkbaar traag op een telefoon).
    let grid = null;
    let cards = [];
    let visible = [];
    let order = []; // volgorde waarin de kaarten nu in de pagina staan
    let frame = null;
    let urlTimer = null;

    return {
        bounds: { priceMin: config.priceMin, priceMax: config.priceMax, yearMin: config.yearMin, yearMax: config.yearMax },
        search: '',
        brand: '',
        body: '',
        fuels: [],
        transmission: '',
        kmMax: 0, // 0 = geen grens
        price: [config.priceMin, config.priceMax],
        year: [config.yearMin, config.yearMax],
        sort: 'newest',
        sortOptions: [
            { v: 'newest', l: 'Nieuwste eerst' },
            { v: 'price_asc', l: 'Prijs (laag naar hoog)' },
            { v: 'price_desc', l: 'Prijs (hoog naar laag)' },
            { v: 'mileage_asc', l: 'Laagste kilometerstand' },
            { v: 'year_desc', l: 'Nieuwste bouwjaar' },
        ],
        drawerOpen: false,
        drawerReady: false,
        count: config.total,
        limit: config.perPage,

        sortLabel() { return (this.sortOptions.find((o) => o.v === this.sort) || {}).l || 'Sorteren'; },
        // Eerst het paneel in de pagina zetten, dan pas openschuiven (anders geen animatie).
        // Native dialoog, net als de fotogalerij: de pagina erachter is dan echt onbereikbaar.
        openDrawer() {
            this.drawerReady = true;
            this.$nextTick(() => {
                if (!this.$refs.drawer.open) this.$refs.drawer.showModal();
                document.documentElement.classList.add('overflow-hidden');
                this.drawerOpen = true;
            });
        },
        closeDrawer() {
            this.drawerOpen = false;
            document.documentElement.classList.remove('overflow-hidden');
            // Pas sluiten als hij uit beeld is geschoven (200 ms); intussen weer geopend? Dan niet.
            setTimeout(() => { if (!this.drawerOpen) this.$refs.drawer.close(); }, 200);
        },

        init() {
            grid = this.$root.querySelector('[data-car-grid]');
            cards = Array.from(grid.querySelectorAll('[data-car]')).map((el) => ({
                el,
                name: el.dataset.name,
                brand: el.dataset.brand,
                body: el.dataset.body,
                fuel: el.dataset.fuel,
                transmission: el.dataset.transmission,
                price: +el.dataset.price,
                year: +el.dataset.year,
                mileage: +el.dataset.mileage,
                created: +el.dataset.created,
                featured: el.dataset.featured === '1',
            }));
            order = cards;
            this.hydrateFromUrl();
            this.render(false); // eerste weergave zonder animatie: de kaarten staan er al
        },

        // Leest de filters uit de URL zodat een gedeelde/bookmarked link
        // dezelfde weergave herstelt. De URL is hier de bron van waarheid.
        hydrateFromUrl() {
            const p = new URLSearchParams(location.search);
            // Onzin in de URL (bv. price_min=abc) negeren i.p.v. "€ NaN" tonen.
            const clamp = (v, lo, hi, d) => Number.isFinite(v) ? Math.min(Math.max(v, lo), hi) : d;
            if (p.has('q')) this.search = p.get('q');
            if (p.has('brand')) this.brand = p.get('brand');
            if (p.has('body_type')) this.body = p.get('body_type');
            if (p.has('transmissie')) this.transmission = p.get('transmissie');
            if (+p.get('km_max') > 0) this.kmMax = +p.get('km_max');
            if (p.has('fuel_type')) this.fuels = p.get('fuel_type').split(',').filter(Boolean);
            if (p.get('price_min')) this.price[0] = clamp(+p.get('price_min'), this.bounds.priceMin, this.bounds.priceMax, this.price[0]);
            if (p.get('price_max')) this.price[1] = clamp(+p.get('price_max'), this.bounds.priceMin, this.bounds.priceMax, this.price[1]);
            if (p.get('year_min')) this.year[0] = clamp(+p.get('year_min'), this.bounds.yearMin, this.bounds.yearMax, this.year[0]);
            if (p.get('year_max')) this.year[1] = clamp(+p.get('year_max'), this.bounds.yearMin, this.bounds.yearMax, this.year[1]);
            if (p.has('sort')) this.sort = p.get('sort');
            // Gedeelde merklinks gebruiken soms de merkstijl (CUPRA), de voorraad Cupra.
            // Herstel de echte keuzewaarde zodat filter, dropdown en URL overeenkomen.
            const requestedBrand = this.brand.trim();
            this.brand = cards.find((c) => c.brand.toLowerCase() === requestedBrand.toLowerCase())?.brand ?? requestedBrand;
            // Omgedraaid bereik (min > max) rechtzetten.
            this.price.sort((a, b) => a - b);
            this.year.sort((a, b) => a - b);
        },

        // Schrijft de actieve filters terug naar de URL (zonder page reload).
        syncUrl() {
            const p = new URLSearchParams();
            if (this.search) p.set('q', this.search);
            if (this.brand) p.set('brand', this.brand);
            if (this.body) p.set('body_type', this.body);
            if (this.fuels.length) p.set('fuel_type', this.fuels.join(','));
            if (this.transmission) p.set('transmissie', this.transmission);
            if (this.kmMax) p.set('km_max', this.kmMax);
            if (this.price[0] != this.bounds.priceMin) p.set('price_min', this.price[0]);
            if (this.price[1] != this.bounds.priceMax) p.set('price_max', this.price[1]);
            if (this.year[0] != this.bounds.yearMin) p.set('year_min', this.year[0]);
            if (this.year[1] != this.bounds.yearMax) p.set('year_max', this.year[1]);
            if (this.sort !== 'newest') p.set('sort', this.sort);
            const qs = p.toString();
            history.replaceState(null, '', qs ? `${location.pathname}?${qs}` : location.pathname);
        },

        toggleFuel(f) {
            this.fuels = this.fuels.includes(f) ? this.fuels.filter((x) => x !== f) : [...this.fuels, f];
            this.apply();
        },

        matches(c) {
            if (!matchesSearch(c.name, this.search)) return false;
            if (this.brand && c.brand !== this.brand) return false;
            if (this.body && c.body !== this.body) return false;
            if (this.fuels.length && !this.fuels.includes(c.fuel)) return false;
            if (this.transmission && c.transmission !== this.transmission) return false;
            if (this.kmMax && c.mileage > this.kmMax) return false;
            if (c.price < this.price[0] || c.price > this.price[1]) return false;
            if (c.year < this.year[0] || c.year > this.year[1]) return false;
            return true;
        },

        // Een schuifregelaar vuurt tientallen keren per seconde: hooguit één keer per beeld rekenen.
        apply() {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => this.render());
        },

        render(animate = true) {
            visible = cards.filter((c) => this.matches(c));

            visible.sort((a, b) => {
                switch (this.sort) {
                    case 'price_asc': return a.price - b.price;
                    case 'price_desc': return b.price - a.price;
                    case 'mileage_asc': return a.mileage - b.mileage;
                    case 'year_desc': return b.year - a.year;
                    default: return (b.featured - a.featured) || (b.created - a.created);
                }
            });

            this.count = visible.length;
            this.limit = config.perPage; // nieuwe filter/sortering begint weer bij de eerste pagina

            // Verbergen via inline display (wint van de flex-class op de kaart).
            cards.forEach((c) => { c.el.style.display = 'none'; c.el.classList.remove('cf-in'); });
            this.reorder();
            if (animate) void grid.offsetWidth; // reflow -> herstart animatie
            visible.slice(0, this.limit).forEach((c, i) => this.reveal(c, i, animate));

            // Safari staat maar 100 URL-wijzigingen per 30 s toe: wacht tot het slepen stopt.
            clearTimeout(urlTimer);
            urlTimer = setTimeout(() => this.syncUrl(), 150);
        },

        // Kaarten alleen verplaatsen als de volgorde echt anders is; alleen filteren laat ze staan.
        reorder() {
            const shown = new Set(visible);
            if (order.filter((c) => shown.has(c)).every((c, i) => c === visible[i])) return;
            order = [...order.filter((c) => !shown.has(c)), ...visible];
            grid.append(...visible.map((c) => c.el));
        },

        reveal(c, i, animate = true) {
            c.el.style.display = '';
            if (!animate) return;
            c.el.style.animationDelay = Math.min(i * 20, 120) + 'ms';
            c.el.classList.add('cf-in');
        },

        showMore() {
            visible.slice(this.limit, this.limit + config.perPage).forEach((c, i) => this.reveal(c, i));
            this.limit += config.perPage;
        },

        get remaining() { return Math.max(this.count - this.limit, 0); },

        reset() {
            this.search = '';
            this.brand = '';
            this.body = '';
            this.fuels = [];
            this.transmission = '';
            this.kmMax = 0;
            this.price = [this.bounds.priceMin, this.bounds.priceMax];
            this.year = [this.bounds.yearMin, this.bounds.yearMax];
            this.sort = 'newest';
            this.apply();
        },

        removeChip(k) {
            if (k === 'search') this.search = '';
            else if (k === 'brand') this.brand = '';
            else if (k === 'body') this.body = '';
            else if (k === 'transmission') this.transmission = '';
            else if (k === 'km') this.kmMax = 0;
            else if (k === 'price') this.price = [this.bounds.priceMin, this.bounds.priceMax];
            else if (k === 'year') this.year = [this.bounds.yearMin, this.bounds.yearMax];
            else if (k.startsWith('fuel:')) this.fuels = this.fuels.filter((f) => f !== k.slice(5));
            this.apply();
        },

        fmt(n) { return nl.format(n); },

        get activeCount() {
            let n = 0;
            if (this.search) n++;
            if (this.brand) n++;
            if (this.body) n++;
            n += this.fuels.length;
            if (this.transmission) n++;
            if (this.kmMax) n++;
            if (this.price[0] != this.bounds.priceMin || this.price[1] != this.bounds.priceMax) n++;
            if (this.year[0] != this.bounds.yearMin || this.year[1] != this.bounds.yearMax) n++;
            return n;
        },

        get hasActiveFilters() { return this.activeCount > 0; },

        get chips() {
            const c = [];
            if (this.search) c.push({ k: 'search', label: '"' + this.search + '"' });
            if (this.brand) c.push({ k: 'brand', label: this.brand });
            if (this.body) c.push({ k: 'body', label: this.body });
            this.fuels.forEach((f) => c.push({ k: 'fuel:' + f, label: f }));
            if (this.transmission) c.push({ k: 'transmission', label: this.transmission });
            if (this.kmMax) c.push({ k: 'km', label: 'Tot ' + this.fmt(this.kmMax) + ' km' });
            if (this.price[0] != this.bounds.priceMin || this.price[1] != this.bounds.priceMax)
                c.push({ k: 'price', label: '€ ' + this.fmt(this.price[0]) + ' – € ' + this.fmt(this.price[1]) });
            if (this.year[0] != this.bounds.yearMin || this.year[1] != this.bounds.yearMax)
                c.push({ k: 'year', label: this.year[0] + ' – ' + this.year[1] });
            return c;
        },
    };
};
