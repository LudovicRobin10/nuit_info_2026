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
  const appliquer = () => {
    const cat = val('filtre'), rar = val('filtre-rarete'), st = val('filtre-statut');
    const an = val('filtre-annee');
    const q = norm(val('filtre-texte'));
    let n = 0;
    document.querySelectorAll('.carte').forEach((c) => {
      const ok = (!cat || c.dataset.categorie === cat)
        && (!rar || c.dataset.rarete === rar)
        && (!st || c.dataset.statut === st)
        && (!an || c.dataset.annee === an)
        && (!q || norm(c.textContent + ' ' + (c.dataset.recherche ?? '')).includes(q));
      c.hidden = !ok;
      if (ok) n++;
    });
    if (compteur) compteur.textContent = n + (n > 1 ? ' réussites affichées' : ' réussite affichée');
  };
  champs.forEach((el) => el.addEventListener('input', appliquer));
  document.getElementById('filtre-reset')?.addEventListener('click', () => {
    champs.forEach((el) => { el.value = ''; });
    appliquer();
  });
  appliquer();
})();
