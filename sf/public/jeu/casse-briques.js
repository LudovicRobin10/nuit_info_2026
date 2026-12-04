(() => {
  const { salleId, salleCle, cartes, ficheRevelee } = window.JEU_DATA;
  const URLS = Object.assign({ victoire: '/api/jeu/victoire', or: '/api/jeu/or', fiche: '/fiche/' }, window.JEU_DATA.urls || {});
  const canvas = document.getElementById('jeu');
  const ctx = canvas.getContext('2d');
  const overlayInv = document.getElementById('overlay-invention');
  const overlayTitre = overlayInv.querySelector('.jeu-overlay__titre');
  const overlayAnnee = overlayInv.querySelector('.jeu-overlay__annee');
  const overlayCat = overlayInv.querySelector('.jeu-overlay__cat');
  const overlayFin = document.getElementById('overlay-fin');
  const finIcone = document.getElementById('fin-icone');
  const finTitre = document.getElementById('fin-titre');
  const finTexte = document.getElementById('fin-texte');
  const finPoints = document.getElementById('fin-points');
  const finGain = document.getElementById('fin-gain');
  const finActions = document.getElementById('fin-actions');

  const W = canvas.width;
  const H = canvas.height;
  const COLS = 6;
  const ROWS = 4;
  const TOTAL = COLS * ROWS;
  const PAD_TOP = 50;
  const PAD_SIDE = 10;
  const GAP = 2;
  const BW = (W - PAD_SIDE * 2 - GAP * (COLS - 1)) / COLS;
  const BH = 22;
  const PADDLE_W = 120;
  const PADDLE_H = 14;
  const BALL_R = 6;
  const BRICK_ZONE_H = ROWS * (BH + GAP);

  const THEMES = {
    salle1: {
      accent: '#00d4ff', glow: 'rgba(0,212,255,',
      brique: 'rgba(20,40,60,0.85)', briqueBord: '#1e3a50',
      fond: '#060d14', grille: 'rgba(0,212,255,0.02)',
      paddle: ['#00d4ff', '#f6d97c', '#00d4ff'],
    },
    salle2: {
      accent: '#a855f7', glow: 'rgba(168,85,247,',
      brique: 'rgba(30,18,48,0.85)', briqueBord: '#2d1a48',
      fond: '#0a0614', grille: 'rgba(168,85,247,0.02)',
      paddle: ['#a855f7', '#f6d97c', '#a855f7'],
    },
  };
  const T = THEMES[salleCle] || THEMES.salle1;

  const OR = '#eab12f';
  const OR_CLAIR = '#f6d97c';

  // Image a reveler
  let revealImg = null;
  let imgReady = false;
  if (ficheRevelee && ficheRevelee.image) {
    revealImg = new Image();
    revealImg.crossOrigin = 'anonymous';
    revealImg.onload = () => { imgReady = true; };
    revealImg.onerror = () => { imgReady = false; };
    revealImg.src = ficheRevelee.image;
  }

  let paddle, balls, bricks, keys = {}, raf = null;
  let overlayTimer = null;
  let particles = [];
  let gameOver = false;
  let speed = 3.5;
  let orCollected = false;
  let totalJetonsGained = 0;

  function buildBricks() {
    const arr = [];
    const orIndex = Math.floor(Math.random() * TOTAL);

    for (let r = 0; r < ROWS; r++) {
      for (let c = 0; c < COLS; c++) {
        const idx = r * COLS + c;
        const isOr = idx === orIndex;
        const isBonus = !isOr && Math.random() < 0.08;
        arr.push({
          x: PAD_SIDE + c * (BW + GAP),
          y: PAD_TOP + r * (BH + GAP),
          w: BW, h: BH,
          alive: true,
          or: isOr,
          bonus: isBonus,
          pulse: Math.random() * Math.PI * 2,
        });
      }
    }
    return arr;
  }

  function createBall(x, y) {
    const angle = -Math.PI / 2 + (Math.random() - 0.5) * 0.6;
    return { x, y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed };
  }

  function init() {
    paddle = (W - PADDLE_W) / 2;
    speed = 4.5;
    balls = [createBall(W / 2, H - 50)];
    bricks = buildBricks();
    particles = [];
    gameOver = false;
    orCollected = false;
    totalJetonsGained = 0;
    overlayFin.hidden = true;
    overlayFin.classList.remove('jeu-fin--visible', 'jeu-fin--victoire', 'jeu-fin--defaite');
    overlayInv.hidden = true;
  }

  // Powerups falling
  let powerups = [];

  function spawnPowerup(x, y) {
    powerups.push({ x, y, vy: 2, type: 'ball' });
  }

  function spawnParticles(x, y, color, count) {
    for (let i = 0; i < count; i++) {
      particles.push({
        x, y,
        vx: (Math.random() - 0.5) * 8,
        vy: (Math.random() - 0.5) * 6 - 3,
        r: Math.random() * 3 + 1,
        life: 1,
        decay: Math.random() * 0.02 + 0.012,
        color,
      });
    }
  }

  function showInvention(fiche) {
    overlayCat.textContent = fiche.categorie;
    overlayCat.style.color = T.accent;
    overlayAnnee.textContent = fiche.annee;
    overlayTitre.textContent = fiche.titre;
    overlayInv.hidden = false;
    overlayInv.classList.add('jeu-overlay--visible');
    clearTimeout(overlayTimer);
    overlayTimer = setTimeout(() => {
      overlayInv.classList.remove('jeu-overlay--visible');
      setTimeout(() => { overlayInv.hidden = true; }, 400);
    }, 2000);
  }

  function showFin(victoire) {
    gameOver = true;
    raf = null;

    overlayFin.hidden = false;
    overlayFin.classList.add(victoire ? 'jeu-fin--victoire' : 'jeu-fin--defaite');

    if (victoire) {
      finIcone.textContent = '✨';
      finTitre.textContent = 'Salle sauvée !';
      const nom = ficheRevelee ? ficheRevelee.titre : 'une invention';
      finTexte.textContent = 'L\'image de ' + nom + ' est révélée !';

      fetch(URLS.victoire, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ salle_id: salleId }),
      })
      .then(r => r.json())
      .then(data => {
        const el = document.getElementById('jetons');
        if (el && data.jetons != null) el.textContent = data.jetons;
        const gain = (data.deja ? 0 : data.gain) + totalJetonsGained;
        finPoints.hidden = gain <= 0;
        if (gain > 0) finGain.textContent = '+' + gain;

        if (ficheRevelee) {
          const link = document.createElement('a');
          link.className = 'bouton';
          link.href = URLS.fiche + ficheRevelee.id;
          link.textContent = 'Voir ' + ficheRevelee.titre;
          finActions.prepend(link);
        }
      })
      .catch(() => {
        finPoints.hidden = totalJetonsGained <= 0;
        if (totalJetonsGained > 0) finGain.textContent = '+' + totalJetonsGained;
      });

      spawnParticles(W / 2, H / 2, 'rgba(246,217,124,1)', 40);
    } else {
      finIcone.textContent = '☠️';
      finTitre.textContent = 'Perdu !';
      const broken = bricks.filter(b => !b.alive).length;
      finTexte.textContent = 'Les inventions retombent dans l\'oubli...\n' + broken + '/' + TOTAL + ' briques cassées.';
      finPoints.hidden = totalJetonsGained <= 0;
      if (totalJetonsGained > 0) finGain.textContent = '+' + totalJetonsGained;
    }

    requestAnimationFrame(() => overlayFin.classList.add('jeu-fin--visible'));
  }

  function collectOr() {
    if (orCollected) return;
    orCollected = true;
    fetch(URLS.or, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ salle_id: salleId }),
    })
    .then(r => r.json())
    .then(data => {
      const el = document.getElementById('jetons');
      if (el && data.jetons != null) el.textContent = data.jetons;
      if (!data.deja) totalJetonsGained += data.gain;
    })
    .catch(() => {});
  }

  // Dessiner l'image revelee sous les briques
  function drawRevealedImage() {
    if (!imgReady || !revealImg) return;
    const zone = { x: PAD_SIDE, y: PAD_TOP, w: W - PAD_SIDE * 2, h: BRICK_ZONE_H };

    // Ratio de l'image pour couvrir la zone (cover)
    const imgRatio = revealImg.width / revealImg.height;
    const zoneRatio = zone.w / zone.h;
    let sw, sh, sx, sy;
    if (imgRatio > zoneRatio) {
      sh = revealImg.height;
      sw = sh * zoneRatio;
      sx = (revealImg.width - sw) / 2;
      sy = 0;
    } else {
      sw = revealImg.width;
      sh = sw / zoneRatio;
      sx = 0;
      sy = (revealImg.height - sh) / 2;
    }

    // Dessiner l'image uniquement dans les zones de briques cassees
    for (const b of bricks) {
      if (b.alive) continue;
      const relX = (b.x - zone.x) / zone.w;
      const relY = (b.y - zone.y) / zone.h;
      const relW = b.w / zone.w;
      const relH = b.h / zone.h;

      ctx.drawImage(
        revealImg,
        sx + relX * sw, sy + relY * sh, relW * sw, relH * sh,
        b.x, b.y, b.w, b.h
      );
    }
  }

  // Fallback : gradient si pas d'image
  function drawRevealedFallback() {
    if (imgReady) return;
    for (const b of bricks) {
      if (b.alive) continue;
      const grad = ctx.createLinearGradient(b.x, b.y, b.x + b.w, b.y + b.h);
      grad.addColorStop(0, T.accent);
      grad.addColorStop(1, OR);
      ctx.globalAlpha = 0.3;
      ctx.fillStyle = grad;
      ctx.fillRect(b.x, b.y, b.w, b.h);
      ctx.globalAlpha = 1;
    }
  }

  function drawBrick(b) {
    if (!b.alive) return;
    b.pulse += 0.03;

    if (b.or) {
      const glow = 0.15 + 0.1 * Math.sin(b.pulse);
      ctx.shadowColor = OR;
      ctx.shadowBlur = 14;
      ctx.fillStyle = OR;
      ctx.fillRect(b.x, b.y, b.w, b.h);
      ctx.shadowBlur = 0;
      ctx.fillStyle = `rgba(246,217,124,${glow})`;
      ctx.fillRect(b.x, b.y, b.w, b.h);
      ctx.fillStyle = '#0a0e17';
      ctx.font = 'bold 11px Gabarito, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('+10', b.x + b.w / 2, b.y + b.h / 2 + 1);
    } else if (b.bonus) {
      ctx.fillStyle = T.brique;
      ctx.fillRect(b.x, b.y, b.w, b.h);
      ctx.fillStyle = '#50c878';
      ctx.fillRect(b.x, b.y + b.h - 3, b.w, 3);
    } else {
      ctx.fillStyle = T.brique;
      ctx.fillRect(b.x, b.y, b.w, b.h);
      ctx.fillStyle = T.briqueBord;
      ctx.fillRect(b.x, b.y, b.w, 1);
    }
  }

  function drawPaddle() {
    const grad = ctx.createLinearGradient(paddle, 0, paddle + PADDLE_W, 0);
    T.paddle.forEach((c, i) => grad.addColorStop(i / (T.paddle.length - 1), c));
    ctx.fillStyle = grad;
    ctx.shadowColor = T.accent;
    ctx.shadowBlur = 12;
    ctx.fillRect(paddle, H - 30, PADDLE_W, PADDLE_H);
    ctx.shadowBlur = 0;
  }

  function drawBalls() {
    for (const ball of balls) {
      ctx.beginPath();
      ctx.arc(ball.x, ball.y, BALL_R, 0, Math.PI * 2);
      ctx.fillStyle = OR_CLAIR;
      ctx.shadowColor = OR;
      ctx.shadowBlur = 14;
      ctx.fill();
      ctx.shadowBlur = 0;
      spawnParticles(ball.x, ball.y, T.glow + '1)', 1);
    }
  }

  function drawParticles() {
    for (let i = particles.length - 1; i >= 0; i--) {
      const p = particles[i];
      p.x += p.vx;
      p.y += p.vy;
      p.vy += 0.08;
      p.life -= p.decay;
      if (p.life <= 0) { particles.splice(i, 1); continue; }
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r * p.life, 0, Math.PI * 2);
      ctx.fillStyle = p.color.replace('1)', (p.life * 0.7) + ')');
      ctx.fill();
    }
  }

  function drawPowerups() {
    for (let i = powerups.length - 1; i >= 0; i--) {
      const p = powerups[i];
      p.y += p.vy;

      // Attraper avec la raquette
      const py = H - 30;
      if (p.y >= py && p.y <= py + PADDLE_H && p.x >= paddle && p.x <= paddle + PADDLE_W) {
        balls.push(createBall(paddle + PADDLE_W / 2, py - 20));
        spawnParticles(p.x, p.y, 'rgba(80,200,120,1)', 10);
        powerups.splice(i, 1);
        continue;
      }
      if (p.y > H + 10) { powerups.splice(i, 1); continue; }

      ctx.beginPath();
      ctx.arc(p.x, p.y, 8, 0, Math.PI * 2);
      ctx.fillStyle = '#50c878';
      ctx.shadowColor = '#50c878';
      ctx.shadowBlur = 8;
      ctx.fill();
      ctx.shadowBlur = 0;
      ctx.fillStyle = '#fff';
      ctx.font = 'bold 10px Gabarito, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('+', p.x, p.y + 1);
    }
  }

  function drawHUD() {
    const alive = bricks.filter(b => b.alive).length;
    const pct = (TOTAL - alive) / TOTAL;

    ctx.fillStyle = 'rgba(248,244,238,0.4)';
    ctx.font = '12px Gabarito, sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('Briques : ' + (TOTAL - alive) + ' / ' + TOTAL, 14, 18);
    ctx.textAlign = 'right';
    ctx.fillText('Balles : ' + balls.length, W - 14, 18);

    // Barre de progression
    const barY = 28;
    const barW = W - 28;
    ctx.fillStyle = 'rgba(248,244,238,0.08)';
    ctx.fillRect(14, barY, barW, 4);
    if (pct > 0) {
      const grad = ctx.createLinearGradient(14, 0, 14 + barW * pct, 0);
      grad.addColorStop(0, T.accent);
      grad.addColorStop(1, OR);
      ctx.fillStyle = grad;
      ctx.fillRect(14, barY, barW * pct, 4);
    }

    ctx.fillStyle = 'rgba(248,244,238,0.05)';
    ctx.fillRect(0, 40, W, 1);

    // Nom de l'invention en cours de revelation
    if (ficheRevelee && pct > 0.1) {
      ctx.globalAlpha = Math.min(1, pct);
      ctx.fillStyle = OR;
      ctx.font = 'bold 11px Gabarito, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(ficheRevelee.titre + ' (' + ficheRevelee.annee + ')', W / 2, 18);
      ctx.globalAlpha = 1;
    }
  }

  function movePaddle(x) {
    paddle = Math.max(0, Math.min(W - PADDLE_W, x));
  }

  function loop() {
    if (gameOver) return;

    if (keys.ArrowLeft) movePaddle(paddle - 7);
    if (keys.ArrowRight) movePaddle(paddle + 7);

    // Mettre a jour chaque balle
    for (let bi = balls.length - 1; bi >= 0; bi--) {
      const ball = balls[bi];
      ball.x += ball.vx;
      ball.y += ball.vy;

      // Murs
      if (ball.x < BALL_R) { ball.x = BALL_R; ball.vx *= -1; }
      if (ball.x > W - BALL_R) { ball.x = W - BALL_R; ball.vx *= -1; }
      if (ball.y < BALL_R) { ball.y = BALL_R; ball.vy *= -1; }

      // Raquette
      const py = H - 30;
      if (ball.vy > 0 && ball.y + BALL_R >= py && ball.y < py + PADDLE_H && ball.x >= paddle - 4 && ball.x <= paddle + PADDLE_W + 4) {
        ball.vy = -Math.abs(ball.vy);
        ball.vx = ((ball.x - paddle - PADDLE_W / 2) / (PADDLE_W / 2)) * 5;
        ball.y = py - BALL_R;
        spawnParticles(ball.x, py, T.glow + '1)', 6);
      }

      // Briques
      for (const b of bricks) {
        if (!b.alive) continue;
        if (ball.x + BALL_R > b.x && ball.x - BALL_R < b.x + b.w && ball.y + BALL_R > b.y && ball.y - BALL_R < b.y + b.h) {
          b.alive = false;
          const fromTop = Math.abs(ball.y - b.y);
          const fromBot = Math.abs(ball.y - (b.y + b.h));
          const fromLeft = Math.abs(ball.x - b.x);
          const fromRight = Math.abs(ball.x - (b.x + b.w));
          if (Math.min(fromTop, fromBot) < Math.min(fromLeft, fromRight)) {
            ball.vy *= -1;
          } else {
            ball.vx *= -1;
          }

          if (b.or) {
            collectOr();
            spawnParticles(b.x + b.w / 2, b.y + b.h / 2, 'rgba(246,217,124,1)', 30);
          } else if (b.bonus) {
            spawnPowerup(b.x + b.w / 2, b.y + b.h);
            spawnParticles(b.x + b.w / 2, b.y + b.h / 2, 'rgba(80,200,120,1)', 12);
          } else {
            spawnParticles(b.x + b.w / 2, b.y + b.h / 2, T.glow + '1)', 8);
          }

          speed = Math.min(6, speed + 0.03);
          const mag = Math.sqrt(ball.vx * ball.vx + ball.vy * ball.vy);
          ball.vx = (ball.vx / mag) * speed;
          ball.vy = (ball.vy / mag) * speed;
          break;
        }
      }

      // Balle perdue
      if (ball.y > H + 20) {
        balls.splice(bi, 1);
      }
    }

    // Dessin
    ctx.fillStyle = T.fond;
    ctx.fillRect(0, 0, W, H);

    // Grille de fond
    ctx.strokeStyle = T.grille;
    ctx.lineWidth = 1;
    for (let x = 0; x < W; x += 40) { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke(); }
    for (let y = 0; y < H; y += 40) { ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke(); }

    // Image revelee sous les briques cassees
    drawRevealedImage();
    drawRevealedFallback();

    bricks.forEach(drawBrick);
    drawParticles();
    drawPowerups();
    drawPaddle();
    drawBalls();
    drawHUD();

    // Ligne de mort
    ctx.fillStyle = 'rgba(231,76,60,0.15)';
    ctx.fillRect(0, H - 4, W, 4);

    // Victoire : toutes les briques cassees
    if (!bricks.some(b => b.alive)) {
      if (ficheRevelee) showInvention(ficheRevelee);
      showFin(true);
      return;
    }

    // Defaite : plus aucune balle
    if (balls.length === 0) {
      showFin(false);
      return;
    }

    raf = requestAnimationFrame(loop);
  }

  function startGame() {
    if (raf) cancelAnimationFrame(raf);
    init();
    powerups = [];
    document.getElementById('demarrer').style.display = 'none';
    // Retirer le lien "Voir fiche" ajoute dynamiquement
    const oldLink = finActions.querySelector('a[href^="' + URLS.fiche + '"]');
    if (oldLink) oldLink.remove();
    raf = requestAnimationFrame(loop);
  }

  document.getElementById('demarrer').addEventListener('click', startGame);
  document.getElementById('btn-rejouer').addEventListener('click', () => {
    document.getElementById('demarrer').style.display = '';
    startGame();
  });

  addEventListener('keydown', (e) => {
    if ((e.key === 'ArrowLeft' || e.key === 'ArrowRight') && raf) e.preventDefault();
    keys[e.key] = true;
    if (e.key === ' ' && !raf && !gameOver) { e.preventDefault(); startGame(); }
  });
  addEventListener('keyup', (e) => { keys[e.key] = false; });

  canvas.addEventListener('pointermove', (e) => {
    const r = canvas.getBoundingClientRect();
    movePaddle((e.clientX - r.left) * (W / r.width) - PADDLE_W / 2);
    if (!raf && !gameOver) startGame();
  });

  canvas.addEventListener('pointerdown', (e) => {
    if (!raf && !gameOver) startGame();
  });

  // Ecran initial
  ctx.fillStyle = T.fond;
  ctx.fillRect(0, 0, W, H);
  ctx.strokeStyle = T.grille;
  for (let x = 0; x < W; x += 40) { ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke(); }
  for (let y = 0; y < H; y += 40) { ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke(); }

  ctx.fillStyle = T.accent;
  ctx.font = 'bold 20px Gabarito, sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText('Bougez la souris pour commencer', W / 2, H / 2 - 10);
  ctx.fillStyle = 'rgba(248,244,238,0.3)';
  ctx.font = '14px Gabarito, sans-serif';
  ctx.fillText('Cassez les briques pour révéler l\'invention cachée', W / 2, H / 2 + 20);
  if (ficheRevelee) {
    ctx.fillStyle = OR;
    ctx.font = 'bold 13px Gabarito, sans-serif';
    ctx.fillText('? ' + ficheRevelee.titre + ' (' + ficheRevelee.annee + ')', W / 2, H / 2 + 48);
  }
})();
