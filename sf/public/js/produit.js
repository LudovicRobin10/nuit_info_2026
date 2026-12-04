(() => {
    const page = document.getElementById('produit-page');
    if (!page) return;
    const type = page.dataset.type;

    // ── Image gallery ──
    const imgs = page.querySelectorAll('.produit__img');
    const thumbs = page.querySelectorAll('.produit__thumb');
    thumbs.forEach(t => {
        t.addEventListener('click', () => {
            const idx = t.dataset.index;
            imgs.forEach(i => i.classList.toggle('produit__img--active', i.dataset.index === idx));
            thumbs.forEach(th => th.classList.toggle('produit__thumb--active', th.dataset.index === idx));
        });
    });

    // ── Size selector ──
    page.querySelectorAll('.produit__size:not(.produit__size--out)').forEach(btn => {
        btn.addEventListener('click', () => {
            page.querySelectorAll('.produit__size').forEach(b => b.classList.remove('produit__size--active'));
            btn.classList.add('produit__size--active');
        });
    });

    // ── Color selector ──
    page.querySelectorAll('.produit__color-swatch').forEach(btn => {
        btn.addEventListener('click', () => {
            page.querySelectorAll('.produit__color-swatch').forEach(b => b.classList.remove('produit__color-swatch--active'));
            btn.classList.add('produit__color-swatch--active');
        });
    });

    // ── Profil toggle (débutant / expert) ──
    const profilBtn = document.getElementById('toggle-profil');
    const profilKey = 'decathlon-profil';
    function applyProfil(expert) {
        page.classList.toggle('mode-expert', expert);
        profilBtn.setAttribute('aria-pressed', expert);
        const label = profilBtn.querySelector('.produit__tool-label');
        label.textContent = expert ? label.dataset.labelOn : label.dataset.labelOff;
        localStorage.setItem(profilKey, expert ? 'expert' : 'debutant');
    }
    applyProfil(localStorage.getItem(profilKey) === 'expert');
    profilBtn.addEventListener('click', () => applyProfil(!page.classList.contains('mode-expert')));

    // ── Clean mode ──
    const cleanBtn = document.getElementById('toggle-clean');
    const cleanKey = 'decathlon-clean';
    function applyClean(on) {
        page.classList.toggle('mode-clean', on);
        cleanBtn.setAttribute('aria-pressed', on);
        localStorage.setItem(cleanKey, on ? '1' : '0');
    }
    applyClean(localStorage.getItem(cleanKey) === '1');
    cleanBtn.addEventListener('click', () => applyClean(!page.classList.contains('mode-clean')));

    // ── Audio mode (Web Speech API) ──
    const audioBtn = document.getElementById('toggle-audio');
    let speaking = false;
    audioBtn.addEventListener('click', () => {
        if (speaking) {
            speechSynthesis.cancel();
            speaking = false;
            audioBtn.querySelector('.produit__tool-label').textContent = 'Audio';
            return;
        }
        const blocks = page.querySelectorAll('[data-audio-text]');
        const isExpert = page.classList.contains('mode-expert');
        let text = '';
        blocks.forEach(el => {
            if (el.classList.contains('profil-debutant') && isExpert) return;
            if (el.classList.contains('profil-expert') && !isExpert) return;
            text += el.textContent.trim() + '. ';
        });
        if (!text) return;
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'fr-FR';
        utter.rate = 0.95;
        utter.onend = () => { speaking = false; audioBtn.querySelector('.produit__tool-label').textContent = 'Audio'; };
        speechSynthesis.speak(utter);
        speaking = true;
        audioBtn.querySelector('.produit__tool-label').textContent = 'Stop';
    });

    // ── Guide personnalisé ──
    const guideForm = document.getElementById('guide-form');
    if (guideForm) {
        guideForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const taille = parseInt(document.getElementById('guide-taille')?.value) || 0;
            const pointure = parseInt(document.getElementById('guide-pointure')?.value) || 0;
            const niveau = document.getElementById('guide-niveau')?.value || 'debutant';
            const results = document.getElementById('guide-results');
            const tailleResult = document.getElementById('guide-taille-result');
            const accessoires = document.getElementById('guide-accessoires');
            const entretien = document.getElementById('guide-entretien');

            if (type === 'riche') {
                // Vélo sizing
                let recommandation = 'M';
                if (taille < 165) recommandation = 'XS';
                else if (taille < 170) recommandation = 'S';
                else if (taille < 178) recommandation = 'M';
                else if (taille < 185) recommandation = 'L';
                else if (taille < 192) recommandation = 'XL';
                else recommandation = 'XXL';

                tailleResult.innerHTML = `
                    <h4>Taille recommandée</h4>
                    <p>Pour votre taille de <strong>${taille} cm</strong>, nous recommandons la taille <strong>${recommandation}</strong>.</p>
                `;
                const accessoiresData = niveau === 'expert'
                    ? ['Compteur GPS', 'Pédales automatiques gravel', 'Sacoche bikepacking', 'Kit tubeless', 'Éclairage haute puissance']
                    : ['Casque vélo', 'Antivol', 'Kit réparation crevaison', 'Bidon + porte-bidon', 'Éclairage avant/arrière'];
                accessoires.innerHTML = `
                    <h4>Accessoires recommandés</h4>
                    <ul>${accessoiresData.map(a => `<li>${a}</li>`).join('')}</ul>
                `;
                entretien.innerHTML = `
                    <h4>Entretien & seconde vie</h4>
                    <ul>
                        <li>Révision annuelle en atelier Decathlon</li>
                        <li>Nettoyage de chaîne tous les 300 km</li>
                        <li>Programme reprise & seconde vie disponible en magasin</li>
                    </ul>
                `;
            } else {
                // Chaussettes sizing
                let tailleSock = '39/42';
                if (pointure && pointure < 39) tailleSock = '35/38';
                else if (pointure && pointure > 42) tailleSock = '43/46';

                tailleResult.innerHTML = `
                    <h4>Taille recommandée</h4>
                    <p>Pour votre pointure <strong>${pointure || '—'}</strong>, nous recommandons la taille <strong>${tailleSock}</strong>.</p>
                `;
                const accessoiresData = niveau === 'expert'
                    ? ['Chaussures de tennis performance', 'Semelles anti-choc', 'Spray anti-odeur']
                    : ['Chaussures de sport multisport', 'Sac à chaussures', 'Lessive sport'];
                accessoires.innerHTML = `
                    <h4>Accessoires recommandés</h4>
                    <ul>${accessoiresData.map(a => `<li>${a}</li>`).join('')}</ul>
                `;
                entretien.innerHTML = `
                    <h4>Entretien</h4>
                    <ul>
                        <li>Lavage machine 30°C</li>
                        <li>Ne pas utiliser d'adoucissant</li>
                        <li>Séchage à l'air libre recommandé</li>
                    </ul>
                `;
            }
            results.hidden = false;
            results.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    // ── Simulated reviews ──
    const reviewsList = document.getElementById('reviews-list');
    if (reviewsList) {
        const reviewsDebutant = [
            { stars: 5, text: 'Super produit, très bon rapport qualité-prix. Je recommande pour tous les débutants !', date: '12/10/2026' },
            { stars: 4, text: 'Confortable et facile à utiliser. Parfait pour commencer.', date: '28/09/2026' },
            { stars: 5, text: 'Excellent achat, je suis très satisfait(e). Livraison rapide.', date: '15/09/2026' },
        ];
        const reviewsExpert = [
            { stars: 4, text: type === 'riche' ? 'Transmission SRAM Apex fluide, bon étagement pour le gravel. La géométrie endurance est un bon compromis mais manque un peu de réactivité en relance.' : 'Bouclette bien placée, bonne tenue au lavage après 50+ cycles. Le coton reste confortable même en été.', date: '05/11/2026' },
            { stars: 5, text: type === 'riche' ? 'Freinage hydraulique efficace même dans la boue. Les pneus Touareg en 45mm offrent un excellent grip sur chemins techniques. Cadre rigide mais pas inconfortable.' : 'Renforts talon/pointe résistants. Élasthanne bien dosé pour le maintien sans compression. Bon choix pour usage intensif multi-sport.', date: '20/10/2026' },
            { stars: 4, text: type === 'riche' ? 'Roues correctes pour le prix, largeur interne 27mm adaptée aux pneus larges. Le poids de 10.88kg en M est compétitif dans cette gamme de prix.' : 'Composition 79% coton agréable. Dommage qu\'il n\'y ait pas de version mi-mollet. Rapport qualité/prix imbattable à 3.99€ les 3 paires.', date: '02/10/2026' },
        ];

        function renderReviews() {
            const isExpert = page.classList.contains('mode-expert');
            const reviews = isExpert ? reviewsExpert : reviewsDebutant;
            reviewsList.innerHTML = reviews.map(r => `
                <div class="review-card">
                    <div class="review-card__header">
                        <span class="review-card__stars">${'★'.repeat(r.stars)}${'☆'.repeat(5 - r.stars)}</span>
                        <span class="review-card__date">${r.date}</span>
                    </div>
                    <p class="review-card__text">${r.text}</p>
                </div>
            `).join('');
        }

        renderReviews();
        const observer = new MutationObserver(() => renderReviews());
        observer.observe(page, { attributes: true, attributeFilter: ['class'] });
    }
})();
