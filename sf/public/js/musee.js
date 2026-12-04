// Jetons gardés dans le navigateur (à déplacer côté serveur).

//UPDATE : total de jetons récupérer en back

const Musee = (() => {
  //let etat = { jetons: 20, gains: [] };
  //try { etat = JSON.parse(localStorage.getItem('musee')) || etat; } catch (e) {}
  //const afficher = () => { document.getElementById('jetons').textContent = etat.jetons; };
  // Crédite une seule fois par clé.
  /*const gagner = (cle, montant) => {
    if (etat.gains.includes(cle)) return false;
    etat.gains.push(cle);
    etat.jetons += montant;
    try { localStorage.setItem('musee', JSON.stringify(etat)); } catch (e) {}
    afficher();
    return true;
  };
  afficher();
  return { gagner, aGagne: (cle) => etat.gains.includes(cle) };*/
})();

// Achat sécurisé d'une carte depuis sa fiche.
document.querySelectorAll('[data-buy-card]').forEach((button) => {
  button.addEventListener('click', async () => {
    const status = button.closest('.fiche-achat')?.querySelector('[data-buy-status]');
    button.disabled = true;
    if (status) status.textContent = 'Achat en cours…';

    try {
      const response = await fetch(button.dataset.url, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: new URLSearchParams({ _token: button.dataset.csrfToken }),
      });
      const result = await response.json();

      if (!response.ok) {
        throw new Error(result.message || 'L’achat a échoué. Veuillez réessayer.');
      }

      const balance = document.getElementById('jetons');
      if (balance && Number.isInteger(result.balance)) {
        balance.textContent = result.balance;
      }

      button.textContent = 'Carte achetée !';
      button.setAttribute('aria-label', result.message);
      if (status) status.textContent = result.message;
      button.closest('.fiche')?.classList.add('fiche--achetee');
    } catch (error) {
      if (status) status.textContent = error.message || 'Une erreur est survenue. Veuillez réessayer.';
      button.disabled = false;
    }
  });
});

/*document.querySelectorAll('[data-gain]').forEach((b) => {
  const marquer = () => { b.disabled = true; b.textContent = 'Déjà découverte'; };
  if (Musee.aGagne(b.dataset.cle)) marquer();
  b.addEventListener('click', () => { Musee.gagner(b.dataset.cle, Number(b.dataset.gain)); marquer(); });
});*/

// Filtres de la visite : catégorie, rareté, statut, année, recherche texte (combinés)
(() => {
  const ids = ['filtre', 'filtre-rarete', 'filtre-statut', 'filtre-annee', 'filtre-texte'];
  const champs = ids.map((id) => document.getElementById(id)).filter(Boolean);
  if (!champs.length) return;
  const val = (id) => (document.getElementById(id)?.value ?? '').trim();
  const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  const compteur = document.getElementById('filtres-compteur');
  // Texte de recherche normalisé calculé une seule fois par carte (et non à chaque frappe)
  const cartes = [...document.querySelectorAll('.carte')].map((c) => ({
    c,
    q: norm(c.textContent + ' ' + (c.dataset.recherche ?? '')),
  }));
  const appliquer = () => {
    const cat = val('filtre'), rar = val('filtre-rarete'), st = val('filtre-statut');
    const an = val('filtre-annee');
    const q = norm(val('filtre-texte'));
    let n = 0;
    cartes.forEach((it) => {
      const d = it.c.dataset;
      const ok = (!cat || d.categorie === cat)
        && (!rar || d.rarete === rar)
        && (!st || d.statut === st)
        && (!an || d.annee === an)
        && (!q || it.q.includes(q));
      if (it.c.hidden === ok) it.c.hidden = !ok; // ne touche au DOM que si l'état change
      if (ok) n++;
    });
    if (compteur) compteur.textContent = n + (n > 1 ? ' réussites affichées' : ' réussite affichée');
  };
  // Les listes appliquent tout de suite ; la saisie texte est temporisée (150 ms)
  let minuteur;
  champs.forEach((el) => el.addEventListener('input', () => {
    clearTimeout(minuteur);
    if (el.id === 'filtre-texte') minuteur = setTimeout(appliquer, 150);
    else appliquer();
  }));
  document.getElementById('filtre-reset')?.addEventListener('click', () => {
    champs.forEach((el) => { el.value = ''; });
    appliquer();
  });
  appliquer();
})();
