<script>
    // Le contenu reste visible sans JavaScript : les animations ne sont que
    // des améliorations, et toutes respectent « réduire les animations ».
    var ipReduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Apparition discrète des blocs à l'arrivée dans l'écran (une seule fois).
    (function () {
        var targets = document.querySelectorAll('.reveal, .reveal-scale');
        if (!('IntersectionObserver' in window) || targets.length === 0) {
            targets.forEach(function (el) { el.classList.add('in'); });
            return;
        }
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -60px 0px' });
        targets.forEach(function (el) { observer.observe(el); });
    })();

    // En-tête : une ombre légère dès que la page a défilé.
    (function () {
        var header = document.querySelector('header.site');
        if (!header) return;
        function update() { header.classList.toggle('scrolled', window.scrollY > 8); }
        update();
        window.addEventListener('scroll', update, { passive: true });
    })();

    // Menu mobile.
    (function () {
        var toggle = document.getElementById('navToggle');
        var nav = document.getElementById('mobileNav');
        if (!toggle || !nav) return;

        function setOpen(open) {
            nav.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        }

        toggle.addEventListener('click', function () {
            setOpen(!nav.classList.contains('open'));
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && nav.classList.contains('open')) {
                setOpen(false);
                toggle.focus();
            }
        });
    })();

    // Menu « Télécharger » (seulement quand un lien de magasin existe).
    (function () {
        var toggle = document.getElementById('downloadToggle');
        var menu = document.getElementById('downloadMenu');
        if (!toggle || !menu) return;

        function close() {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            if (!menu.hidden) { close(); return; }
            menu.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
        });

        document.addEventListener('click', function (event) {
            if (!menu.hidden && !menu.contains(event.target) && event.target !== toggle) close();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') close();
        });
    })();

    // Onglets (contrôle segmenté) : indicateur qui glisse, contenu qui change
    // en fondu, reçu qui passe de « En cours » à « Confirmée », poche dont la
    // jauge se remplit et dont le montant défile jusqu'à sa valeur.
    (function () {
        var NNBSP = ' ';

        function formatAmount(value, suffix) {
            var digits = String(Math.round(value));
            var out = '';
            for (var i = 0; i < digits.length; i++) {
                if (i > 0 && (digits.length - i) % 3 === 0) out += NNBSP;
                out += digits[i];
            }
            return out + suffix;
        }

        // Fait défiler un montant (« 120 000 F ») depuis zéro, une fois par affichage.
        function countUp(el) {
            if (!el || ipReduceMotion) return;
            var text = el.getAttribute('data-amount') || el.textContent;
            el.setAttribute('data-amount', text);
            var match = text.replace(/[\s  ]/g, '').match(/^(\d+)(.*)$/);
            if (!match) return;
            var target = parseInt(match[1], 10);
            var suffix = match[2] ? NNBSP + match[2] : '';
            var start = null;
            var duration = 600;
            function frame(now) {
                if (start === null) start = now;
                var t = Math.min(1, (now - start) / duration);
                var eased = 1 - Math.pow(1 - t, 3);
                el.textContent = formatAmount(target * eased, suffix);
                if (t < 1) requestAnimationFrame(frame); else el.textContent = text;
            }
            requestAnimationFrame(frame);
        }

        function playReceipt(panel) {
            var receipt = panel && panel.querySelector('[data-receipt]');
            if (!receipt) return;
            var pending = receipt.querySelector('[data-step="pending"]');
            var done = receipt.querySelector('[data-step="done"]');
            var label = pending.querySelector('[data-step-label]');
            var check = done.querySelector('.status-dot').innerHTML;
            function settle() {
                pending.className = 'status-step done';
                pending.querySelector('.status-dot').innerHTML = check;
                label.textContent = 'Envoyée au serveur';
                done.className = 'status-step done';
            }
            if (ipReduceMotion) { settle(); return; }
            pending.className = 'status-step pending';
            pending.querySelector('.status-dot').innerHTML = '';
            label.textContent = 'En cours';
            done.className = 'status-step waiting';
            clearTimeout(receipt._timer);
            receipt._timer = setTimeout(settle, 1600);
        }

        function playPocket(panel) {
            if (!panel) return;
            var meter = panel.querySelector('.pocket-meter span');
            if (meter && !ipReduceMotion) {
                meter.classList.remove('fill');
                void meter.offsetWidth;
                meter.classList.add('fill');
            }
            countUp(panel.querySelector('.pocket-amount'));
        }

        function enter(panel) {
            if (!panel || ipReduceMotion) return;
            panel.classList.remove('panel-enter');
            void panel.offsetWidth;
            panel.classList.add('panel-enter');
        }

        document.querySelectorAll('[role="tablist"]').forEach(function (list) {
            var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
            var indicator = document.createElement('span');
            indicator.className = 'seg-indicator';
            indicator.setAttribute('aria-hidden', 'true');
            list.insertBefore(indicator, list.firstChild);
            list.classList.add('has-indicator');

            function current() {
                return tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0] || tabs[0];
            }
            function moveIndicator() {
                var tab = current();
                indicator.style.width = tab.offsetWidth + 'px';
                indicator.style.height = tab.offsetHeight + 'px';
                indicator.style.transform = 'translate(' + tab.offsetLeft + 'px, ' + tab.offsetTop + 'px)';
            }

            function select(tab, focus) {
                var panel = null;
                tabs.forEach(function (t) {
                    var on = t === tab;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.tabIndex = on ? 0 : -1;
                    var p = document.getElementById(t.getAttribute('aria-controls'));
                    p.hidden = !on;
                    if (on) panel = p;
                });
                if (focus) tab.focus();
                moveIndicator();
                enter(panel);
                playReceipt(panel);
                playPocket(panel);
            }

            tabs.forEach(function (tab, i) {
                tab.addEventListener('click', function () { select(tab, false); });
                tab.addEventListener('keydown', function (event) {
                    var next = null;
                    if (event.key === 'ArrowRight') next = tabs[(i + 1) % tabs.length];
                    if (event.key === 'ArrowLeft') next = tabs[(i - 1 + tabs.length) % tabs.length];
                    if (event.key === 'Home') next = tabs[0];
                    if (event.key === 'End') next = tabs[tabs.length - 1];
                    if (next) { event.preventDefault(); select(next, true); }
                });
            });

            // Position initiale, sans glissement, puis suivi des redimensionnements.
            indicator.classList.add('no-anim');
            moveIndicator();
            requestAnimationFrame(function () { indicator.classList.remove('no-anim'); });
            window.addEventListener('resize', moveIndicator);
            if (document.fonts && document.fonts.ready) document.fonts.ready.then(moveIndicator);

            // Premier affichage : on joue le visuel quand la section arrive à l'écran.
            if (!('IntersectionObserver' in window)) {
                var p0 = document.getElementById(current().getAttribute('aria-controls'));
                playReceipt(p0); playPocket(p0);
                return;
            }
            var seen = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        var p = document.getElementById(current().getAttribute('aria-controls'));
                        playReceipt(p);
                        playPocket(p);
                        seen.disconnect();
                    }
                });
            }, { threshold: 0.5 });
            seen.observe(list.parentElement);
        });
    })();
</script>
