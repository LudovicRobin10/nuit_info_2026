/* Fiche produit caméléon — Salle Sport du musée (défi Decathlon, Nuit de l'Info 2026).
   Tout est calculé localement à partir des données affichées : aucune IA, aucun appel réseau. */
(() => {
    const page = document.getElementById('cameleon');
    if (!page) return;

    const $ = (s, el = page) => el.querySelector(s);
    const $$ = (s, el = page) => [...el.querySelectorAll(s)];
    const annonce = $('[data-annonce]');
    const dire = (txt) => { if (annonce) { annonce.textContent = ''; setTimeout(() => { annonce.textContent = txt; }, 30); } };
    const euros = (v) => Number(v).toLocaleString('fr-FR', { style: 'currency', currency: 'EUR' });
    const CLE = 'cameleon-reglages';
    const reglages = Object.assign({ texte: 100, epure: false, lisible: false, contraste: false }, JSON.parse(localStorage.getItem(CLE) || '{}'));
    const sauver = () => localStorage.setItem(CLE, JSON.stringify(reglages));

    /* ── Profil débutant / expert ── */
    const appliquerProfil = (profil, annoncer) => {
        page.dataset.profil = profil;
        $$('[data-ouvrir-expert]').forEach((d, i) => { d.open = profil === 'expert' || i < 2; });
        if (annoncer) dire(profil === 'expert' ? 'Discours expert : détails techniques affichés.' : 'Discours débutant : l\'essentiel en mots simples.');
    };
    $$('input[name="cam-profil"]').forEach((r) => r.addEventListener('change', () => appliquerProfil(r.value, true)));
    appliquerProfil(page.dataset.profil, false);

    /* ── Réglages de lecture ── */
    const appliquerReglages = () => {
        page.style.setProperty('--cam-echelle', reglages.texte / 100);
        $('[data-texte-val]').textContent = reglages.texte + ' %';
        ['epure', 'lisible', 'contraste'].forEach((k) => {
            page.classList.toggle('cam--' + k, reglages[k]);
            const b = $(`[data-bascule="${k}"]`);
            if (b) b.setAttribute('aria-pressed', String(reglages[k]));
        });
    };
    $$('[data-bascule]').forEach((b) => b.addEventListener('click', () => {
        const k = b.dataset.bascule;
        reglages[k] = !reglages[k];
        appliquerReglages(); sauver();
        dire(`${b.textContent.trim()} ${reglages[k] ? 'activée' : 'désactivée'}`.replace('Contraste renforcé activée', 'Contraste renforcé activé').replace('Contraste renforcé désactivée', 'Contraste renforcé désactivé'));
    }));
    $$('[data-texte]').forEach((b) => b.addEventListener('click', () => {
        reglages.texte = Math.min(160, Math.max(90, reglages.texte + 10 * Number(b.dataset.texte)));
        appliquerReglages(); sauver();
    }));
    appliquerReglages();

    /* ── Synthèse vocale (Web Speech API du navigateur) ── */
    const btnLire = $('[data-audio="lire"]');
    const btnStop = $('[data-audio="stop"]');
    const vitesse = $('[data-audio-vitesse]');
    if (!('speechSynthesis' in window)) {
        btnLire.disabled = true;
        btnLire.textContent = 'Audio non disponible';
    } else {
        let etat = 'arret';
        const majBoutons = () => {
            btnLire.textContent = etat === 'lecture' ? '❚❚ Pause' : (etat === 'pause' ? '▶ Reprendre' : '▶ Écouter le résumé');
            btnStop.disabled = etat === 'arret';
        };
        btnLire.addEventListener('click', () => {
            if (etat === 'lecture') { speechSynthesis.pause(); etat = 'pause'; return majBoutons(); }
            if (etat === 'pause') { speechSynthesis.resume(); etat = 'lecture'; return majBoutons(); }
            const tpl = $(`template[data-audio-texte="${page.dataset.profil}"]`);
            let texte = tpl ? tpl.content.textContent.replace(/\s+/g, ' ').trim() : '';
            const res = $('[data-guide-resultat]');
            if (res && res.textContent.trim()) texte += ' ' + res.textContent.trim();
            const u = new SpeechSynthesisUtterance(texte);
            u.lang = 'fr-FR';
            u.rate = Number(vitesse.value);
            const voix = speechSynthesis.getVoices().find((v) => v.lang && v.lang.startsWith('fr'));
            if (voix) u.voice = voix;
            u.onend = u.onerror = () => { etat = 'arret'; majBoutons(); };
            speechSynthesis.cancel();
            speechSynthesis.speak(u);
            etat = 'lecture'; majBoutons();
        });
        btnStop.addEventListener('click', () => { speechSynthesis.cancel(); etat = 'arret'; majBoutons(); btnLire.focus(); });
        window.addEventListener('pagehide', () => speechSynthesis.cancel());
    }

    /* ── Galerie : vignettes ── */
    $$('.cam-galerie').forEach((g) => {
        const principale = $('.cam-galerie__principale', g);
        $$('.cam-vignette', g).forEach((v) => v.addEventListener('click', () => {
            principale.src = v.dataset.src;
            principale.alt = v.dataset.alt;
            $$('.cam-vignette', g).forEach((x) => x.removeAttribute('aria-current'));
            v.setAttribute('aria-current', 'true');
        }));
    });

    /* ── Coloris → modèle (galerie + tailles) ── */
    const groupeTailles = () => $$('.cam-tailles').find((f) => !f.hidden);
    const tailleChoisie = () => { const g = groupeTailles(); return g ? $('input:checked', g) : null; };

    const prixAffiche = $('[data-prix-affiche]');
    const prixUnitaire = $('[data-prix-unitaire]');
    const majPrix = () => {
        const t = tailleChoisie();
        if (!t) return;
        if (prixAffiche && t.dataset.prix) prixAffiche.textContent = euros(t.dataset.prix);
        if (prixUnitaire && t.dataset.unitaire) prixUnitaire.textContent = euros(t.dataset.unitaire);
        majLots();
    };
    $$('input[name="cam-modele"]').forEach((r) => r.addEventListener('change', () => {
        $$('[data-modele]').forEach((el) => {
            const actif = el.dataset.modele === r.value;
            el.hidden = !actif;
            if (el.tagName === 'FIELDSET') el.disabled = !actif;
        });
        const g = groupeTailles();
        if (g && !$('input:checked', g)) { const libre = $('input:not(:disabled)', g); if (libre) libre.checked = true; }
        majPrix();
        dire('Coloris ' + r.parentElement.textContent.trim().replace(/\s+/g, ' '));
    }));
    page.addEventListener('change', (e) => { if (e.target.name && e.target.name.startsWith('cam-taille-')) { majPrix(); surlignerColonne(e.target.value); } });

    /* ── Lots (textile) ── */
    const lots = $('[data-lots]');
    function majLots() {
        if (!lots) return;
        const t = tailleChoisie();
        const n = Math.min(20, Math.max(1, parseInt($('#nb-lots').value, 10) || 1));
        const res = $('[data-lots-resultat]');
        if (!t || !t.dataset.prix) { res.textContent = 'Choisissez une taille disponible.'; return; }
        const q = Number(t.dataset.quantite || 1);
        res.innerHTML = `<strong>${n} lot${n > 1 ? 's' : ''}</strong> = ${n * q} paires pour <strong>${euros(n * Number(t.dataset.prix))}</strong>`
            + (t.dataset.unitaire ? ` (${euros(t.dataset.unitaire)} la paire)` : '');
    }
    if (lots) {
        $('#nb-lots').addEventListener('input', majLots);
        $$('[data-lots-pas]', lots).forEach((b) => b.addEventListener('click', () => {
            const i = $('#nb-lots');
            i.value = Math.min(20, Math.max(1, (parseInt(i.value, 10) || 1) + Number(b.dataset.lotsPas)));
            majLots();
        }));
        majLots();
    }

    /* ── Guide des tailles ── */
    function surlignerColonne(taille) {
        $$('[data-cotes] [data-col]').forEach((c) => c.classList.toggle('cam-col-active', c.dataset.col === taille));
    }
    const choisirTaille = (taille) => {
        const g = groupeTailles();
        const r = g && $$('input', g).find((i) => i.value === taille && !i.disabled);
        if (r) { r.checked = true; majPrix(); }
        surlignerColonne(taille);
        return !!r;
    };
    $$('[data-guide]').forEach((form) => form.addEventListener('submit', (e) => {
        e.preventDefault();
        const sortie = $('[data-guide-resultat]', form);
        const champ = $('input', form);
        const v = parseInt(champ.value, 10);
        if (!v) { sortie.textContent = 'Indiquez une valeur pour obtenir une taille.'; champ.focus(); return; }
        let html = '';
        if (form.dataset.guide === 'velo') {
            const plages = JSON.parse(form.dataset.plages);
            const ok = plages.filter((p) => v >= p.min && v <= p.max);
            if (!ok.length) {
                html = `${v} cm est hors des plages du guide (${plages[0].min} à ${plages[plages.length - 1].max} cm). Demandez conseil en magasin.`;
            } else if (ok.length > 1) {
                const conseil = $('template[data-conseil]', form).content.textContent.trim();
                html = `Vous êtes entre <strong>${ok[0].taille}</strong> et <strong>${ok[1].taille}</strong>. ${conseil.split('. ').find((s) => s.includes('entre 2 tailles')) || ''}`;
                const dispo = choisirTaille(ok[0].taille);
                if (!dispo) html += ` (${ok[0].taille} indisponible)`;
            } else {
                html = `Taille conseillée : <strong>${ok[0].taille}</strong> (${ok[0].min}–${ok[0].max} cm).`;
                if (!choisirTaille(ok[0].taille)) html += ' Cette taille est indisponible pour le moment.';
                else html += ' Elle est sélectionnée et sa colonne est surlignée dans le tableau des cotes.';
            }
        } else {
            const g = groupeTailles();
            const r = g && $$('input', g).find((i) => { const [a, b] = i.value.split('/').map(Number); return v >= a && v <= b; });
            if (!r) html = `Pas de taille du lot pour la pointure ${v}.`;
            else if (r.disabled) html = `Taille <strong>${r.value}</strong> : indisponible dans ce coloris.`;
            else { r.checked = true; majPrix(); html = `Taille conseillée : <strong>${r.value}</strong>. Elle est sélectionnée.`; }
        }
        sortie.innerHTML = html;
    }));

    /* ── Charge maximale (vélo) ── */
    const charge = $('[data-charge]');
    if (charge) {
        const max = Number(charge.dataset.charge);
        const calc = () => {
            const c = Number(charge.elements.cycliste.value) || 0;
            const b = Number(charge.elements.bagages.value) || 0;
            const total = c + b;
            const barre = $('[data-charge-barre]', charge);
            const res = $('[data-charge-resultat]', charge);
            barre.style.width = Math.min(100, total / max * 100) + '%';
            charge.classList.toggle('cam-charge--depasse', total > max);
            if (!c) { res.textContent = ''; return; }
            res.textContent = total > max
                ? `${total} kg : dépasse la limite de ${max} kg de ${total - max} kg. Allégez le chargement.`
                : `${total} kg sur ${max} kg autorisés : il reste ${max - total} kg de marge.`;
        };
        charge.addEventListener('input', calc);
        charge.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
    }

    /* ── Filtre des accessoires ── */
    const filtres = $('[data-filtres]');
    if (filtres) {
        filtres.addEventListener('change', (e) => {
            const u = e.target.value;
            let n = 0;
            $$('.cam-accessoires li').forEach((li) => {
                const ok = !u || li.dataset.usages.split(' ').includes(u);
                li.hidden = !ok; if (ok) n++;
            });
            dire(`${n} accessoire${n > 1 ? 's' : ''} affiché${n > 1 ? 's' : ''}`);
        });
    }
})();
