// Jetons gardés dans le navigateur (à déplacer côté serveur).

//UPDATE : total de jetons récupérer en back

/*const Musee = (() => {
  let etat = { jetons: 20, gains: [] };
  try { etat = JSON.parse(localStorage.getItem('musee')) || etat; } catch (e) {}
  const afficher = () => { document.getElementById('jetons').textContent = etat.jetons; };
  // Crédite une seule fois par clé.
  const gagner = (cle, montant) => {
    if (etat.gains.includes(cle)) return false;
    etat.gains.push(cle);
    etat.jetons += montant;
    try { localStorage.setItem('musee', JSON.stringify(etat)); } catch (e) {}
    afficher();
    return true;
  };
  afficher();
  return { gagner, aGagne: (cle) => etat.gains.includes(cle) };
})();

document.querySelectorAll('[data-gain]').forEach((b) => {
  const marquer = () => { b.disabled = true; b.textContent = 'Déjà découverte'; };
  if (Musee.aGagne(b.dataset.cle)) marquer();
  b.addEventListener('click', () => { Musee.gagner(b.dataset.cle, Number(b.dataset.gain)); marquer(); });
});

document.getElementById('filtre')?.addEventListener('change', (e) => {
  document.querySelectorAll('.carte').forEach((c) => {
    c.hidden = e.target.value !== '' && c.dataset.categorie !== e.target.value;
  });
});*/
