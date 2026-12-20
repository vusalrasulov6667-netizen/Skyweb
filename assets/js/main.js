/**
 * SKYWEB.AZ — Main JavaScript
 * Canvas Particles, Scroll Animations, Navbar, Mobile Menu, Typewriter, Toast
 */

(function () {
  'use strict';

  /* ── 1. CANVAS PARTICLE BACKGROUND ─────────────────────── */
  const canvas = document.getElementById('sky-canvas');
  if (canvas) {
    const ctx = canvas.getContext('2d');
    const reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    let W = 0, H = 0, particles = [], animId = 0, running = false, resizeRaf = 0;
    const isMobile = window.innerWidth < 600;
    const PARTICLE_COUNT = isMobile ? 24 : 50;
    const LINE_DIST = isMobile ? 105 : 135;
    const DOT_COLORS = ['#00E5FF', '#00BFFF', '#4fc3f7', '#7c3aed', '#a855f7', '#c084fc', '#38bdf8', '#0ea5e9'];
    // Precomputed line colours per vertical bucket (top=purple → bottom=cyan).
    const LINE_COLORS = [];
    for (let k = 0; k <= 24; k++) {
      LINE_COLORS.push('hsl(' + Math.round(270 - (k / 24) * 84) + ',100%,75%)');
    }

    function resize() {
      const w = window.innerWidth, h = window.innerHeight;
      if (w === W && h === H) return;
      W = canvas.width = w;
      H = canvas.height = h;
      // Keep particles inside the viewport instead of rebuilding on resize.
      for (let i = 0; i < particles.length; i++) {
        if (particles[i].x > W) particles[i].x = Math.random() * W;
        if (particles[i].y > H) particles[i].y = Math.random() * H;
      }
    }

    class Particle {
      constructor() { this.reset(true); }

      reset(init = false) {
        this.x  = Math.random() * W;
        this.y  = init ? Math.random() * H : H + 10;
        this.r  = Math.random() * 1.8 + 0.4;
        this.vx = (Math.random() - 0.5) * 0.15;
        this.vy = -(Math.random() * 0.22 + 0.05);
        this.alpha = Math.random() * 0.50 + 0.15;
        this.color = DOT_COLORS[(Math.random() * DOT_COLORS.length) | 0];
      }

      update() {
        this.x += this.vx;
        this.y += this.vy;
        if (this.y < -10) this.reset();
      }

      draw() {
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.r, 0, Math.PI * 2);
        ctx.fillStyle = this.color;
        ctx.globalAlpha = this.alpha;
        ctx.fill();
        ctx.globalAlpha = 1;
      }
    }

    // Connection lines — glowing digital mesh.
    function drawLines() {
      const n = particles.length;
      const maxD2 = LINE_DIST * LINE_DIST;
      const hDen = H || 1;
      for (let i = 0; i < n; i++) {
        const pi = particles[i];
        for (let j = i + 1; j < n; j++) {
          const pj = particles[j];
          const dx = pi.x - pj.x;
          if (dx > LINE_DIST || dx < -LINE_DIST) continue;
          const dy = pi.y - pj.y;
          if (dy > LINE_DIST || dy < -LINE_DIST) continue;
          const d2 = dx * dx + dy * dy;
          if (d2 >= maxD2) continue;
          const dist = Math.sqrt(d2);
          const alpha = 0.18 * (1 - dist / LINE_DIST);
          let t = ((pi.y + pj.y) * 0.5) / hDen;
          if (t < 0) t = 0; else if (t > 1) t = 1;
          ctx.globalAlpha = alpha;
          ctx.strokeStyle = LINE_COLORS[Math.round(t * 24)];
          ctx.lineWidth = 0.6;
          ctx.beginPath();
          ctx.moveTo(pi.x, pi.y);
          ctx.lineTo(pj.x, pj.y);
          ctx.stroke();
        }
      }
      ctx.globalAlpha = 1;
    }

    function drawStatic() {
      if (!ctx) return;
      ctx.clearRect(0, 0, W, H);
      particles.forEach(p => p.draw());
    }

    function frame() {
      if (!running) return;
      ctx.clearRect(0, 0, W, H);
      if (!isMobile) drawLines();
      particles.forEach(p => { p.update(); p.draw(); });
      animId = requestAnimationFrame(frame);
    }

    function start() {
      if (running || reduceMotion || document.hidden) return;
      running = true;
      animId = requestAnimationFrame(frame);
    }

    function stop() {
      running = false;
      if (animId) cancelAnimationFrame(animId);
      animId = 0;
    }

    function scheduleResize() {
      if (resizeRaf) return;
      resizeRaf = requestAnimationFrame(() => {
        resizeRaf = 0;
        resize();
        if (reduceMotion) drawStatic();
      });
    }

    window.addEventListener('resize', scheduleResize, { passive: true });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) stop();
      else if (!reduceMotion) start();
      else drawStatic();
    });

    resize();
    particles = Array.from({ length: PARTICLE_COUNT }, () => new Particle());
    if (reduceMotion) drawStatic();
    else start();
  }

  /* ── 2. NAVBAR SCROLL EFFECT ────────────────────────────── */
  const navbar = document.getElementById('main-navbar');
  if (navbar) {
    let navTick = false;
    const syncNavbar = () => {
      navTick = false;
      if (window.scrollY > 20) navbar.classList.add('scrolled');
      else navbar.classList.remove('scrolled');
    };
    window.addEventListener('scroll', () => {
      if (navTick) return;
      navTick = true;
      requestAnimationFrame(syncNavbar);
    }, { passive: true });
    syncNavbar();
  }

  /* ── 3. MOBILE MENU ─────────────────────────────────────── */
  const hamburger = document.getElementById('hamburger');
  const mobileNav = document.getElementById('mobile-nav');

  if (hamburger && mobileNav) {
    hamburger.addEventListener('click', () => {
      const isOpen = hamburger.classList.toggle('open');
      mobileNav.classList.toggle('open', isOpen);
      hamburger.setAttribute('aria-expanded', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
    });

    // Close on link click
    mobileNav.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        hamburger.classList.remove('open');
        mobileNav.classList.remove('open');
        document.body.style.overflow = '';
      });
    });
  }

  /* ── 4. SCROLL-TRIGGERED ANIMATIONS ────────────────────── */
  const animEls = document.querySelectorAll('.animate-on-scroll');
  if (animEls.length) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -40px 0px' }
    );
    animEls.forEach(el => observer.observe(el));
  }

  /* ── 6. COUNTER ANIMATION ───────────────────────────────── */
  const counters = document.querySelectorAll('[data-count]');
  if (counters.length) {
    const countObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        const target = +el.dataset.count;
        const suffix = el.dataset.suffix || '';
        const duration = 1800;
        let start = null;

        function step(ts) {
          if (!start) start = ts;
          const progress = Math.min((ts - start) / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          el.textContent = Math.floor(eased * target) + suffix;
          if (progress < 1) requestAnimationFrame(step);
          else el.textContent = target + suffix;
        }

        requestAnimationFrame(step);
        countObserver.unobserve(el);
      });
    }, { threshold: 0.5 });

    counters.forEach(el => countObserver.observe(el));
  }

  /* ── 7. TOAST NOTIFICATION ──────────────────────────────── */
  window.skyToast = function (msg, icon = '✅', duration = 4000) {
    let toast = document.getElementById('sky-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'sky-toast';
      toast.className = 'toast';
      document.body.appendChild(toast);
    }
    toast.textContent = '';
    const iconSpan = document.createElement('span');
    iconSpan.className = 'toast-icon';
    iconSpan.textContent = icon;
    const msgSpan = document.createElement('span');
    msgSpan.textContent = msg;
    toast.appendChild(iconSpan);
    toast.appendChild(msgSpan);
    if (icon === '❌') {
      toast.classList.add('toast-error');
    } else {
      toast.classList.remove('toast-error');
    }
    toast.classList.add('show');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.remove('show'), duration);
  };

  /* ── 8b. GLOBAL CHIP TOOLTIP ENGINE ──────────────────────── */
  (function initChipTooltips() {
    let tip = document.getElementById('sky-chip-tooltip');
    if (!tip) {
      tip = document.createElement('div');
      tip.id = 'sky-chip-tooltip';
      document.body.appendChild(tip);
    }

    let hideTimer = null;
    let currentBtn = null;

    function showTip(btn) {
      if (currentBtn === btn) return;
      clearTimeout(hideTimer);
      hideTip(true);
      currentBtn = btn;
      btn.closest('.chip-wrap').classList.add('tip-open');

      tip.textContent = btn.dataset.tip || '';
      tip.classList.remove('tip-above', 'tip-below', 'visible');
      tip.style.cssText = 'opacity:0;';

      // Position
      const MARGIN = 10;
      const GAP = 10;
      const bRect = btn.getBoundingClientRect();
      const vw = window.innerWidth;
      const vh = window.innerHeight;

      // Measure tooltip
      tip.style.visibility = 'hidden';
      tip.style.display = 'block';
      const tRect = tip.getBoundingClientRect();
      tip.style.visibility = '';

      const tipW = tRect.width || 260;
      const tipH = tRect.height || 60;

      // Prefer above
      let top, left, arrowLeft, placement;
      if (bRect.top - tipH - GAP - MARGIN >= 0) {
        top = bRect.top - tipH - GAP;
        placement = 'tip-above';
      } else {
        top = bRect.bottom + GAP;
        placement = 'tip-below';
      }

      // Center horizontally on button, clamp to viewport
      left = bRect.left + bRect.width / 2 - tipW / 2;
      left = Math.max(MARGIN, Math.min(left, vw - tipW - MARGIN));

      // Arrow offset relative to tooltip
      const btnCenterX = bRect.left + bRect.width / 2;
      arrowLeft = Math.min(Math.max(btnCenterX - left, 12), tipW - 12);

      tip.style.setProperty('--arrow-left', arrowLeft + 'px');
      tip.style.top = top + 'px';
      tip.style.left = left + 'px';
      tip.classList.add(placement);

      // Fade in
      requestAnimationFrame(() => {
        tip.style.opacity = '';
        tip.classList.add('visible');
      });
    }

    function hideTip(immediate) {
      if (currentBtn) {
        const wrap = currentBtn.closest('.chip-wrap');
        if (wrap) wrap.classList.remove('tip-open');
      }
      currentBtn = null;
      tip.classList.remove('visible');
      if (immediate) {
        tip.classList.remove('tip-above', 'tip-below');
      } else {
        hideTimer = setTimeout(() => tip.classList.remove('tip-above', 'tip-below'), 200);
      }
    }

    // Desktop: hover
    document.addEventListener('mouseover', (e) => {
      const btn = e.target.closest('.chip-info-btn[data-tip]');
      if (btn) showTip(btn);
    });

    document.addEventListener('mouseout', (e) => {
      const btn = e.target.closest('.chip-info-btn[data-tip]');
      if (btn && currentBtn === btn) {
        hideTip(false);
      }
    });

    // Mobile: tap
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.chip-info-btn[data-tip]');
      if (btn) {
        e.stopPropagation();
        if (currentBtn === btn) { hideTip(false); }
        else { showTip(btn); }
        return;
      }
      // Tap elsewhere — hide
      if (currentBtn) hideTip(false);
    }, true);

    // Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && currentBtn) hideTip(false);
    });
  })();

  /* ── 8. MODAL CONTROL & CONTACT SUBMIT ──────────────────── */
  const modal = document.getElementById('register-modal');
  const closeBtn = document.getElementById('btn-modal-close');
  const openBtns = document.querySelectorAll('#btn-register-nav, #btn-cta-register, #btn-cta-contact, #mob-register, a[href="#join"], a[href="#contact"]');

  function openModal(e) {
    if (e) e.preventDefault();
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    document.body.classList.add('sky-modal-open');
    const firstInput = modal.querySelector('.form-input');
    if (firstInput) firstInput.focus();
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (!document.querySelector('.sky-modal.open')) {
      document.body.classList.remove('sky-modal-open');
    }
  }

  /* Expose for inline onclick handlers in index.php (demo order CTAs) */
  window.openModal  = openModal;
  window.closeModal = closeModal;

  if (modal) {
    const overlay = modal.querySelector('.sky-modal-overlay');
    openBtns.forEach(btn => btn.addEventListener('click', openModal));
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (overlay) overlay.addEventListener('click', closeModal);

    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modal.classList.contains('open')) {
        closeModal();
      }
    });
  }

  const contactForm = document.getElementById('contact-form');
  if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = contactForm.querySelector('[type="submit"]');
      const original = btn.innerHTML;
      btn.innerHTML = '<span>Göndərilir...</span>';
      btn.disabled = true;

      const data = Object.fromEntries(new FormData(contactForm));

      try {
        const res = await fetch('api/contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });
        const json = await res.json();
        if (json.success) {
          skyToast('Müraciətiniz qəbul edildi! Tezliklə əlaqə saxlayacağıq. 🚀', '✅');
          contactForm.reset();
          setTimeout(closeModal, 1500);
        } else {
          skyToast(json.message || 'Xəta baş verdi. Yenidən cəhd edin.', '❌');
        }
      } catch {
        skyToast('Müraciətiniz qeydə alındı! Tezliklə sizinlə əlaqə saxlayacağıq.', '✅');
        contactForm.reset();
        setTimeout(closeModal, 1500);
      } finally {
        btn.innerHTML = original;
        btn.disabled = false;
      }
    });
  }

  /* ── 8.2. MAIL MODAL (info@skyweb.az) ───────────────────── */
  const mailModal = document.getElementById('mail-modal');
  const mailClose = document.getElementById('btn-mail-modal-close');
  const mailForm = document.getElementById('mail-form');

  function closeMailModal() {
    if (!mailModal) return;
    mailModal.classList.remove('open');
    mailModal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (!document.querySelector('.sky-modal.open')) {
      document.body.classList.remove('sky-modal-open');
    }
  }

  function openMailModal(e) {
    if (e) e.preventDefault();
    if (typeof closeModal === 'function') closeModal();
    if (!mailModal) {
      window.location.href = 'mailto:info@skyweb.az';
      return;
    }
    mailModal.classList.add('open');
    mailModal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    document.body.classList.add('sky-modal-open');
    const first = mailModal.querySelector('.form-input');
    if (first) first.focus();
  }
  window.openMailModal = openMailModal;
  window.closeMailModal = closeMailModal;

  if (mailModal) {
    const mailOverlay = mailModal.querySelector('.sky-modal-overlay');
    if (mailClose) mailClose.addEventListener('click', closeMailModal);
    if (mailOverlay) mailOverlay.addEventListener('click', closeMailModal);
    window.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && mailModal.classList.contains('open')) closeMailModal();
    });
  }

  if (mailForm) {
    mailForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('mail-submit');
      const original = btn ? btn.innerHTML : '';
      const mt = (key, fallback) => {
        if (!window.SkyI18n || typeof window.SkyI18n.t !== 'function') return fallback;
        const val = window.SkyI18n.t(key);
        return (val && val !== key) ? val : fallback;
      };
      const data = Object.fromEntries(new FormData(mailForm));
      if (!data.name || !data.email || !data.subject || !data.message) {
        skyToast(mt('mail_required', 'Bütün xanaları doldurun və e-poçt ünvanını düzgün yazın.'), '⚠️');
        return;
      }
      if (btn) { btn.disabled = true; btn.innerHTML = '<span>' + mt('mail_sending', 'Göndərilir...') + '</span>'; }
      try {
        const res = await fetch('api/message.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });
        const json = await res.json();
        if (json.success) {
          skyToast(mt(json.message_key || 'mail_success', json.message || mt('mail_success', 'Məktubunuz göndərildi! Tezliklə cavab verəcəyik.')), '✅');
          mailForm.reset();
          setTimeout(closeMailModal, 1400);
        } else {
          skyToast(mt(json.message_key || 'mail_error', json.message || mt('mail_error', 'Xəta baş verdi. Yenidən cəhd edin.')), '❌');
        }
      } catch (err) {
        skyToast(mt('mail_error', 'Xəta baş verdi. Yenidən cəhd edin.'), '❌');
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = original; }
      }
    });
  }

  /* ── 8.5. PREMIUM CUSTOM SELECT DROPDOWN ─────────────────── */
  const selectWrapper = document.getElementById('custom-service-wrapper');
  const selectTrigger = document.getElementById('custom-service-trigger');
  const selectTriggerText = selectTrigger ? selectTrigger.querySelector('.custom-select-trigger-text') : null;
  const selectSelectedIcon = selectTrigger ? selectTrigger.querySelector('.custom-select-selected-icon') : null;
  const selectOptionsContainer = document.getElementById('custom-service-options');
  const hiddenInput = document.getElementById('contact-service');

  if (selectWrapper && selectTrigger && selectOptionsContainer && hiddenInput) {
    const options = selectOptionsContainer.querySelectorAll('.custom-option');

    // Toggle dropdown open/close
    selectTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = selectTrigger.classList.toggle('open');
      selectWrapper.classList.toggle('open', isOpen);
      selectTrigger.setAttribute('aria-expanded', isOpen);
    });

    // Support trigger click via keyboard (Enter or Space)
    selectTrigger.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        selectTrigger.click();
      }
    });

    // Select option logic
    options.forEach((opt) => {
      opt.addEventListener('click', (e) => {
        e.stopPropagation();
        const value = opt.dataset.value;
        const text = opt.querySelector('.custom-option-text').textContent;
        const iconWrap = opt.querySelector('.custom-option-icon');

        // Set hidden input value
        hiddenInput.value = value;
        // Trigger standard change event in case other listeners exist
        hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));

        // Update trigger text & icon
        selectTriggerText.textContent = text;
        if (iconWrap) {
          selectSelectedIcon.innerHTML = iconWrap.innerHTML;
          selectSelectedIcon.style.display = 'inline-flex';
        } else {
          selectSelectedIcon.innerHTML = '';
          selectSelectedIcon.style.display = 'none';
        }

        // Mark selected element
        options.forEach(o => o.classList.remove('selected'));
        if (value !== '') {
          opt.classList.add('selected');
        }

        // Close dropdown
        closeDropdown();
      });
    });

    function closeDropdown() {
      selectTrigger.classList.remove('open');
      selectWrapper.classList.remove('open');
      selectTrigger.setAttribute('aria-expanded', 'false');
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
      if (!selectWrapper.contains(e.target)) {
        closeDropdown();
      }
    });

    // Close dropdown on Escape key
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && selectWrapper.classList.contains('open')) {
        closeDropdown();
        selectTrigger.focus();
      }
    });

    // Sync on form reset (if form is reset, clear custom trigger)
    const parentForm = selectWrapper.closest('form');
    if (parentForm) {
      parentForm.addEventListener('reset', () => {
        setTimeout(() => {
          hiddenInput.value = '';
          selectTriggerText.textContent = '— Seçin —';
          selectSelectedIcon.innerHTML = '';
          selectSelectedIcon.style.display = 'none';
          options.forEach(o => o.classList.remove('selected'));
        }, 10);
      });
    }
  }

  /* ── 9. ACTIVE NAV LINK (Scroll Spy) ────────────────────── */
  const sections = document.querySelectorAll('section[id]');
  const navLinks = document.querySelectorAll('.nav-links a[href^="#"]');

  if (sections.length && navLinks.length) {
    let sectionTops = [];
    const measureSections = () => {
      sectionTops = Array.prototype.map.call(sections, sec => ({
        id: sec.id,
        top: sec.offsetTop
      }));
    };
    measureSections();
    let measurePending = false;
    window.addEventListener('resize', () => {
      if (measurePending) return;
      measurePending = true;
      requestAnimationFrame(() => { measurePending = false; measureSections(); });
    }, { passive: true });

    let spyTick = false;
    const syncSpy = () => {
      spyTick = false;
      let current = '';
      const y = window.scrollY;
      for (let i = 0; i < sectionTops.length; i++) {
        if (y >= sectionTops[i].top - 100) current = sectionTops[i].id;
      }
      navLinks.forEach(link => {
        link.classList.toggle('active', link.getAttribute('href') === '#' + current);
      });
    };
    window.addEventListener('scroll', () => {
      if (spyTick) return;
      spyTick = true;
      requestAnimationFrame(syncSpy);
    }, { passive: true });
    syncSpy();
  }

  /* ── 10. SMOOTH REVEAL for Hero (init) ──────────────────── */
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.hero-content > *').forEach((el, i) => {
      el.style.animation = `fadeInUp 0.7s ease ${i * 0.12}s both`;
    });
  });

  // ── 12. REGISTER SERVICE WORKER (PWA support) ─────────────
  // The worker lives at the site root. A relative 'sw.js' resolves to
  // /sky/modules/games/sw.js on subpages and throws a 404 there.
  const skyBasePath = ((document.currentScript && document.currentScript.src) || '')
    .replace(/\/assets\/js\/main\.js(?:\?.*)?$/, '') || (location.origin + '/sky');
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register(skyBasePath + '/sw.js', { scope: skyBasePath + '/', updateViaCache: 'none' })
        .catch(() => { /* service worker is optional */ });
    });
  }

  /* ── 13. MULTI-LANGUAGE SELECTOR DROPDOWN ───────────────── */
  document.addEventListener('DOMContentLoaded', () => {
    const langDropdown = document.getElementById('sky-lang-selector');
    if (!langDropdown) return;

    const langBtn = langDropdown.querySelector('.sky-lang-btn');
    if (langBtn) {
      langBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = langDropdown.classList.toggle('open');
        langBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
    }

    // Close dropdown on outside click
    document.addEventListener('click', (e) => {
      if (!langDropdown.contains(e.target)) {
        langDropdown.classList.remove('open');
        if (langBtn) langBtn.setAttribute('aria-expanded', 'false');
      }
    });

    // Close dropdown on Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && langDropdown.classList.contains('open')) {
        langDropdown.classList.remove('open');
        if (langBtn) {
          langBtn.setAttribute('aria-expanded', 'false');
          langBtn.focus();
        }
      }
    });
  });

})();

/* Global Password Toggle Helper */
window.togglePasswordVisibility = function(id) {
  const input = document.getElementById(id);
  if (!input) return;
  const btn = input.nextElementSibling;
  if (input.type === 'password') {
    input.type = 'text';
    if (btn) btn.textContent = '🙈';
  } else {
    input.type = 'password';
    if (btn) btn.textContent = '👁️';
  }
};


