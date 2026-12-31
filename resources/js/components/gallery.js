// Fotogalerij op de detailpagina, met schermvullende weergave (lightbox). Beide zijn een gewone
// schuifstrook (scroll-snap): de foto volgt de vinger en de browser regelt vaart en vastklikken.
// `i` is de foto in beeld; knoppen, pijltjes, miniaturen en vegen veranderen allemaal alleen `i`.
// De native dialoog maakt de hele achtergrond inert, inclusief WhatsApp en de skiplink.

const position = (track) => Math.round(track.scrollLeft / track.clientWidth);

export default ({ photos }) => {
    let sharpenTimer = null;

    return {
        photos, // per foto: src, srcset, xs (miniatuur) en ratio
        i: 0,
        full: false,
        zoomed: false,
        browsing: false,
        // Per foto een echte false: van undefined maakt Alpine een lege src, en die telt als kapotte foto.
        ready: photos.map((_, n) => n === 0), // deze foto's mogen laden: de huidige en zijn buren
        done: photos.map(() => false), // al binnen
        loaded: [], // in de lightbox zichtbaar
        sharp: [], // in de lightbox op volle grootte

        init() {
            if (!photos.length) return;

            // De buurfoto's pas na de pagina zelf: ze mogen de eerste foto niet vertragen.
            if (document.readyState === 'complete') this.finished(0);
            else window.addEventListener('load', () => this.finished(0), { once: true });

            this.$watch('i', (n) => {
                this.browsing = true;
                this.prepare();
                // De miniaturen (9 KB) van de volgende foto's alvast: bij snel doortikken staat er dan meteen iets.
                this.$refs.thumbs?.querySelectorAll('img').forEach((img, k) => { if (k > n && k < n + 6) img.loading = 'eager'; });
                this.align(this.$refs.track);
                this.align(this.$refs.fullTrack);
                this.sharpen();

                // Actieve miniatuur in beeld houden (alleen horizontaal: de pagina zelf mag niet verspringen).
                const strip = this.$refs.thumbs;
                const thumb = strip?.children[n];
                if (thumb) strip.scrollTo({ left: thumb.offsetLeft - (strip.clientWidth - thumb.clientWidth) / 2, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            });

            // Ingezoomd met twee vingers: dan schuift een vinger door de foto en bladert hij niet.
            // Een gekantelde telefoon verandert de breedte: dezelfde foto weer recht zetten.
            window.visualViewport?.addEventListener('resize', () => {
                this.zoomed = window.visualViewport.scale > 1.01;
                this.align(this.$refs.track);
                this.align(this.$refs.fullTrack);
            });
        },

        // Bepaalt welke foto's laden. Eerst de foto in beeld; pas als die er is de buren: één vooruit voor wie
        // alleen kijkt, twee vooruit en één terug voor wie bladert. Foto's die je voorbijtikt worden afgebroken
        // (ready = false haalt de bron weg), anders houden ze op traag internet de foto op waar je stopt.
        prepare() {
            const count = photos.length;
            const ahead = this.browsing ? [1, 2] : [1];
            const isStep = (n, step) => n === (this.i + step + count) % count;
            photos.forEach((_, n) => {
                this.ready[n] = this.done[n] || n === this.i
                    || ahead.some((step) => isStep(n, step) && (this.done[this.i] || this.ready[n]))
                    || (this.browsing && this.done[this.i] && isStep(n, -1));
            });
        },

        // Geladen of kapot: in beide gevallen is de volgende aan de beurt.
        finished(n) {
            this.done[n] = true;
            this.prepare();
        },

        // Tot de foto er is staat de miniatuur (9 KB) er al, ook bij de twee buren: vegen toont nooit een leeg vlak.
        placeholder(n) { return this.ready[n] || Math.abs(n - this.i) <= 2 ? { backgroundImage: `url("${photos[n].xs}")` } : {}; },

        next() { this.go((this.i + 1) % photos.length); },
        prev() { this.go((this.i - 1 + photos.length) % photos.length); },
        go(n) { this.i = n; },

        // Zonder glijden: een klik toont de foto meteen.
        align(track) {
            if (track?.clientWidth && position(track) !== this.i) track.scrollTo({ left: this.i * track.clientWidth, behavior: 'instant' });
        },

        // Alleen de strook die je ziet telt; de andere beweegt mee.
        scrolled(track, isFull) {
            if (isFull === this.full && track.clientWidth) this.i = position(track);
        },

        // Vergroot toont eerst de foto die al geladen is; blijf je kijken, dan komt de volle grootte.
        sharpen() {
            clearTimeout(sharpenTimer);
            sharpenTimer = setTimeout(() => { if (this.full && this.loaded[this.i]) this.sharp[this.i] = true; }, 300);
        },

        open() {
            if (!photos.length) return;
            this.full = true;
            document.documentElement.classList.add('overflow-hidden');
            this.$nextTick(() => {
                this.$refs.lightbox.showModal();
                this.align(this.$refs.fullTrack);
                this.sharpen();
                this.$refs.closeFull.focus();
            });
        },

        close() {
            if (!this.full) return;
            this.full = false;
            document.documentElement.classList.remove('overflow-hidden');
            this.$refs.lightbox.close();
            // Safari focust een aangeklikte knop niet altijd. Keer expliciet terug
            // naar de galerijknop, ook wanneer de foto zelf de dialoog opende.
            this.$refs.openFull.focus({ preventScroll: true });
        },
    };
};
