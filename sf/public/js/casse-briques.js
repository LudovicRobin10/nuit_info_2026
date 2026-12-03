(() => {
  const canvas = document.getElementById('jeu');
  const ctx = canvas.getContext('2d');
  const message = document.getElementById('message');
  const L = 90; // largeur de la raquette
  let raquette, balle, briques, touches = {}, boucle = null;

  function init() {
    raquette = (canvas.width - L) / 2;
    balle = { x: 240, y: 280, vx: 3, vy: -3, r: 7 };
    briques = [];
    for (let l = 0; l < 4; l++)
      for (let c = 0; c < 8; c++)
        briques.push({ x: 4 + c * 59.5, y: 30 + l * 22, w: 55, h: 18 });
  }

  function dessiner() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#8d99ae';
    briques.forEach((b) => ctx.fillRect(b.x, b.y, b.w, b.h));
    ctx.fillStyle = '#ffd166';
    ctx.fillRect(raquette, 300, L, 10);
    ctx.beginPath();
    ctx.arc(balle.x, balle.y, balle.r, 0, Math.PI * 2);
    ctx.fill();
  }

  const placer = (x) => { raquette = Math.max(0, Math.min(canvas.width - L, x)); };

  function fin(texte) {
    message.textContent = texte;
    boucle = null;
  }

  function tour() {
    if (touches.ArrowLeft) placer(raquette - 6);
    if (touches.ArrowRight) placer(raquette + 6);
    balle.x += balle.vx;
    balle.y += balle.vy;
    if (balle.x < balle.r || balle.x > canvas.width - balle.r) balle.vx *= -1;
    if (balle.y < balle.r) balle.vy *= -1;
    if (balle.vy > 0 && balle.y + balle.r >= 300 && balle.y < 310 && balle.x >= raquette && balle.x <= raquette + L) {
      balle.vy *= -1;
      balle.vx = ((balle.x - raquette - L / 2) / (L / 2)) * 4;
    }
    const i = briques.findIndex((b) => balle.x > b.x && balle.x < b.x + b.w && balle.y - balle.r < b.y + b.h && balle.y + balle.r > b.y);
    if (i >= 0) { briques.splice(i, 1); balle.vy *= -1; }
    dessiner();
    if (!briques.length) {
      return fin(Musee.gagner('salle-1', 15) ? 'Salle sauvée : +15 jetons !' : 'Salle sauvée !');
    }
    if (balle.y > canvas.height) return fin('Perdu, réessayez.');
    boucle = requestAnimationFrame(tour);
  }

  document.getElementById('demarrer').addEventListener('click', () => {
    if (boucle) cancelAnimationFrame(boucle);
    message.textContent = '';
    init();
    boucle = requestAnimationFrame(tour);
  });
  addEventListener('keydown', (e) => {
    if (e.key.startsWith('Arrow') && boucle) e.preventDefault();
    touches[e.key] = true;
  });
  addEventListener('keyup', (e) => { touches[e.key] = false; });
  canvas.addEventListener('pointermove', (e) => {
    const r = canvas.getBoundingClientRect();
    placer((e.clientX - r.left) * (canvas.width / r.width) - L / 2);
  });

  init();
  dessiner();
})();
