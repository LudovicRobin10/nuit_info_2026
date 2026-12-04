(() => {
  const lerp = (a, b, t) => a + (b - a) * t;

  // Parallax on hero images
  const heroLeft = document.querySelector('.ciao-hero__left img');
  const heroRight = document.querySelector('.ciao-hero__right img');
  const heroCenter = document.querySelector('.ciao-hero__center');

  // Floating elements that bob up/down on scroll
  const floaters = document.querySelectorAll('[data-scroll-float]');

  // Slide-in elements
  const slideIns = document.querySelectorAll('[data-scroll-slide]');
  const observed = new Set();

  // Intersection observer for slide-in
  const slideObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting && !observed.has(entry.target)) {
        observed.add(entry.target);
        entry.target.classList.add('is-visible');
      }
    });
  }, { threshold: 0.15 });

  slideIns.forEach(el => slideObserver.observe(el));

  // Cards stagger
  const cards = document.querySelectorAll('.carte');
  const cardObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting && !observed.has(entry.target)) {
        observed.add(entry.target);
        entry.target.classList.add('is-visible');
      }
    });
  }, { threshold: 0.1 });

  cards.forEach((card, i) => {
    // Décalage d'apparition plafonné (6 cartes max d'écart) : sinon la 140e carte attendait ~14 s.
    card.style.setProperty('--card-i', i % 6);
    cardObserver.observe(card);
  });

  // Stats counter animation
  const statNums = document.querySelectorAll('.stats-row__number');
  const statObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting && !observed.has(entry.target)) {
        observed.add(entry.target);
        const target = parseInt(entry.target.textContent, 10);
        animateCount(entry.target, target);
      }
    });
  }, { threshold: 0.5 });

  statNums.forEach(el => statObserver.observe(el));

  function animateCount(el, target) {
    const duration = 1200;
    const start = performance.now();
    el.textContent = '0';
    function tick(now) {
      const t = Math.min((now - start) / duration, 1);
      const ease = 1 - Math.pow(1 - t, 3);
      el.textContent = Math.round(target * ease);
      if (t < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }

  // Main scroll loop
  let ticking = false;

  function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
      const y = window.scrollY;
      const vh = window.innerHeight;

      // Hero parallax: images shift opposite directions
      if (heroLeft && heroRight) {
        const heroProgress = Math.min(y / vh, 1.5);
        heroLeft.style.transform = `translateY(${heroProgress * 80}px) scale(${1 + heroProgress * 0.05})`;
        heroRight.style.transform = `translateY(${heroProgress * 60}px) scale(${1 + heroProgress * 0.03})`;
      }

      // Hero center floats up slightly
      if (heroCenter) {
        const cp = Math.min(y / vh, 1);
        heroCenter.style.transform = `translateY(${cp * -40}px)`;
        heroCenter.style.opacity = Math.max(1 - cp * 1.2, 0);
      }

      // Floating elements: sine-wave bob tied to scroll
      floaters.forEach(el => {
        const rect = el.getBoundingClientRect();
        const center = rect.top + rect.height / 2;
        const ratio = center / vh;
        const speed = parseFloat(el.dataset.scrollFloat) || 1;
        const translateY = Math.sin(ratio * Math.PI * 2 + y * 0.003) * 30 * speed;
        const translateX = Math.cos(ratio * Math.PI * 1.5 + y * 0.002) * 15 * speed;
        const rotate = Math.sin(ratio * Math.PI + y * 0.002) * 5 * speed;
        el.style.transform = `translate(${translateX}px, ${translateY}px) rotate(${rotate}deg)`;
      });

      // Sections: parallax on section headings
      document.querySelectorAll('.section-musee h2').forEach(h2 => {
        const rect = h2.getBoundingClientRect();
        if (rect.top < vh && rect.bottom > 0) {
          const progress = (vh - rect.top) / (vh + rect.height);
          h2.style.transform = `translateX(${(progress - 0.5) * 40}px)`;
        }
      });

      ticking = false;
    });
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
})();
