/**
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti (272001)
 * Safe Interactive JavaScript Engine (Zero innerHTML DOM sinks)
 */

document.addEventListener('DOMContentLoaded', () => {
  initStickyHeaderElevation();
  initScrollUrlSync();
  initNoticeTicker();
  initScrollMotion();
  initNavDropdown();
  initMobileDrawer();
  initInfrastructureTabs();
  initTopperFilters();
  initAdmissionModal();
  initAppleLightbox();
  initPublicAnalytics();
});

function initScrollUrlSync() {
  const navLinks = Array.from(document.querySelectorAll('.nav-link[href], .nav-dropdown-item[href]'));
  const normalizePath = (p) => {
    const cleaned = String(p || '/').replace(/\/index\.(?:php|html)$/i, '/').replace(/\/+$/, '') || '/';
    return cleaned;
  };
  const currentPath = normalizePath(window.location.pathname);

  const isHomepage = !!(document.getElementById('home') && document.getElementById('wings'));
  if (!isHomepage) {
    navLinks.forEach((link) => {
      try {
        const u = new URL(link.href, window.location.origin);
        if (!u.hash && normalizePath(u.pathname) === currentPath) {
          link.classList.add('active');
        }
      } catch (_) {}
    });
    return;
  }

  const sectionIds = ['home', 'wings', 'streams', 'infrastructure', 'toppers', 'blogs', 'contact'];
  const sections = sectionIds
    .map((id) => ({ id, el: document.getElementById(id) }))
    .filter((item) => item.el !== null);

  if (!sections.length) return;

  let activeSection = 'home';
  let allowHashWrite = false;
  let ticking = false;
  const cleanBase = window.location.pathname.replace(/index\.(?:php|html)$/i, '');

  function setNavActive(sectionId) {
    const targetHash = '#' + sectionId;
    navLinks.forEach((link) => {
      try {
        const u = new URL(link.href, window.location.origin);
        if (normalizePath(u.pathname) !== currentPath) {
          link.classList.remove('active');
          return;
        }
        const matchDirect = u.hash === targetHash;
        const matchAlias = (sectionId === 'streams' && u.hash === '#iti');
        link.classList.toggle('active', matchDirect || matchAlias);
      } catch (_) {}
    });
  }

  function evaluatePosition() {
    ticking = false;
    const scrollPos = window.scrollY;
    const probeY = scrollPos + 140;
    let detected = 'home';

    const atPageBottom = (window.innerHeight + scrollPos) >= (document.documentElement.scrollHeight - 40);
    if (scrollPos < 80) {
      detected = 'home';
    } else if (atPageBottom) {
      detected = sections[sections.length - 1].id;
    } else {
      for (let i = 0; i < sections.length; i++) {
        const rectTop = sections[i].el.getBoundingClientRect().top + scrollPos;
        if (rectTop <= probeY) {
          detected = sections[i].id;
        }
      }
    }

    if (detected !== activeSection) {
      activeSection = detected;
      setNavActive(activeSection);

      if (allowHashWrite && window.history && typeof window.history.replaceState === 'function') {
        const nextHash = (activeSection === 'home') ? '' : '#' + activeSection;
        const nextUrl = (cleanBase || '/') + window.location.search + nextHash;
        if (nextUrl !== window.location.pathname + window.location.search + window.location.hash) {
          window.history.replaceState(null, '', nextUrl);
        }
      }
    }
  }

  // Defer scrollspy URL overwrite briefly if landing with a deep hash
  setNavActive(window.location.hash ? window.location.hash.slice(1) : 'home');
  setTimeout(() => { allowHashWrite = true; }, 400);

  window.addEventListener('scroll', () => {
    allowHashWrite = true;
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(evaluatePosition);
    }
  }, { passive: true });
}

function initStickyHeaderElevation() {
  const header = document.querySelector('.header-wrapper');
  if (!header) return;
  const syncScroll = () => {
    header.classList.toggle('is-scrolled', window.scrollY > 12);
  };
  syncScroll();
  window.addEventListener('scroll', syncScroll, { passive: true });
}

function initNoticeTicker() {
  const bulletin = document.getElementById('heroNoticeBulletin');
  if (!bulletin) return;

  const slides = Array.from(bulletin.querySelectorAll('.notice-slide'));
  const prevBtn = document.getElementById('noticePrevBtn');
  const nextBtn = document.getElementById('noticeNextBtn');
  const counterEl = document.getElementById('noticeCounter');
  const progressFill = document.getElementById('noticeProgressFill');

  if (slides.length < 2) return;

  let current = 0;
  let timer = null;
  let exitTimer = null;
  const intervalMs = 4200;
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function resetProgress() {
    if (!progressFill || prefersReducedMotion) return;
    progressFill.classList.remove('running');
    void progressFill.offsetWidth;
    progressFill.classList.add('running');
  }

  function showSlide(targetIdx) {
    const nextIdx = (targetIdx + slides.length) % slides.length;
    if (nextIdx === current) return;

    const outgoing = slides[current];
    const incoming = slides[nextIdx];

    if (exitTimer) clearTimeout(exitTimer);

    outgoing.classList.remove('active');
    if (!prefersReducedMotion) {
      outgoing.classList.add('is-exiting');
    }
    outgoing.setAttribute('aria-hidden', 'true');
    const outLink = outgoing.querySelector('a');
    if (outLink) outLink.setAttribute('tabindex', '-1');

    incoming.classList.remove('is-exiting');
    incoming.classList.add('active');
    incoming.removeAttribute('aria-hidden');
    const inLink = incoming.querySelector('a');
    if (inLink) inLink.removeAttribute('tabindex');

    exitTimer = setTimeout(() => {
      outgoing.classList.remove('is-exiting');
    }, 360);

    current = nextIdx;
    if (counterEl) {
      counterEl.textContent = `${current + 1} / ${slides.length}`;
    }
    resetProgress();
  }

  function startAuto() {
    stopAuto();
    resetProgress();
    timer = setInterval(() => {
      showSlide(current + 1);
    }, prefersReducedMotion ? 5000 : intervalMs);
  }

  function stopAuto() {
    if (timer) {
      clearInterval(timer);
      timer = null;
    }
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', (e) => {
      showSlide(current - 1);
      if (e.detail > 0) prevBtn.blur();
      startAuto();
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', (e) => {
      showSlide(current + 1);
      if (e.detail > 0) nextBtn.blur();
      startAuto();
    });
  }

  bulletin.addEventListener('mouseenter', stopAuto);
  bulletin.addEventListener('mouseleave', startAuto);
  bulletin.addEventListener('focusin', (e) => {
    if (e.target !== prevBtn && e.target !== nextBtn) {
      stopAuto();
    }
  });
  bulletin.addEventListener('focusout', (e) => {
    if (!bulletin.contains(e.relatedTarget)) {
      startAuto();
    }
  });

  startAuto();
}

function initScrollMotion() {
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReducedMotion || typeof IntersectionObserver === 'undefined') return;

  const targets = Array.from(document.querySelectorAll(
    '.wing-card, .stream-glass-card, .spotlight-panel, .infra-showcase-box, .blog-card-glass, .subpage-wrap .apple-card'
  ));
  if (!targets.length) return;

  document.documentElement.classList.add('js-scroll-ready');

  const initialVisibleFloor = Math.max(window.innerHeight, 950);
  targets.forEach((el, idx) => {
    el.classList.add('anim-scroll');
    const rect = el.getBoundingClientRect();
    if (rect.top < initialVisibleFloor) {
      el.classList.add('anim-visible');
    } else {
      el.style.transitionDelay = `${(idx % 4) * 55}ms`;
    }
  });

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('anim-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.05, rootMargin: '80px 0px 80px 0px' });

  targets.forEach((el) => {
    if (!el.classList.contains('anim-visible')) {
      observer.observe(el);
    }
  });

  // Failsafe so all cards settle crisp without staying dimmed
  setTimeout(() => {
    targets.forEach((el) => el.classList.add('anim-visible'));
  }, 1200);
}

function createEl(tag, attrs = {}, children = []) {
  const el = document.createElement(tag);
  Object.entries(attrs).forEach(([k, v]) => {
    if (k === 'class') el.className = v;
    else if (k === 'text') el.textContent = v;
    else if (v !== null && v !== undefined) el.setAttribute(k, String(v));
  });
  children.forEach(child => {
    if (typeof child === 'string') {
      el.appendChild(document.createTextNode(child));
    } else if (child instanceof Node) {
      el.appendChild(child);
    }
  });
  return el;
}

function createCheckSvg() {
  const ns = 'http://www.w3.org/2000/svg';
  const svg = document.createElementNS(ns, 'svg');
  svg.setAttribute('viewBox', '0 0 24 24');
  svg.setAttribute('fill', 'none');
  svg.setAttribute('stroke', 'currentColor');
  svg.setAttribute('stroke-width', '2');
  svg.setAttribute('aria-hidden', 'true');
  const poly = document.createElementNS(ns, 'polyline');
  poly.setAttribute('points', '20 6 9 17 4 12');
  svg.appendChild(poly);
  return svg;
}

function createPinSvg() {
  const ns = 'http://www.w3.org/2000/svg';
  const svg = document.createElementNS(ns, 'svg');
  svg.setAttribute('width', '13');
  svg.setAttribute('height', '13');
  svg.setAttribute('viewBox', '0 0 24 24');
  svg.setAttribute('fill', 'none');
  svg.setAttribute('stroke', 'currentColor');
  svg.setAttribute('stroke-width', '1.75');
  svg.setAttribute('aria-hidden', 'true');
  const p = document.createElementNS(ns, 'path');
  p.setAttribute('d', 'M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z');
  const c = document.createElementNS(ns, 'circle');
  c.setAttribute('cx', '12');
  c.setAttribute('cy', '10');
  c.setAttribute('r', '3');
  svg.appendChild(p);
  svg.appendChild(c);
  return svg;
}

function resolveMediaSrc(path) {
  const clean = String(path || '').trim().replace(/^\/+/, '');
  if (!clean) return '';
  if (/^https?:\/\//i.test(clean)) return clean;
  const base = window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') + '/' : '';
  return base + clean;
}

/* --------------------------------------------------------------------------
   1. DESKTOP EXPLORE DROPDOWN (ACCESSIBLE)
   -------------------------------------------------------------------------- */
function initNavDropdown() {
  const dropdown = document.querySelector('.nav-dropdown');
  if (!dropdown) return;
  const toggle = dropdown.querySelector('.nav-dropdown-toggle');
  if (!toggle) return;

  toggle.addEventListener('click', (e) => {
    e.preventDefault();
    const isOpen = dropdown.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(isOpen));
  });

  document.addEventListener('click', (e) => {
    if (!dropdown.contains(e.target)) {
      dropdown.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && dropdown.classList.contains('open')) {
      dropdown.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    }
  });
}

/* --------------------------------------------------------------------------
   2. MOBILE DRAWER NAVIGATION
   -------------------------------------------------------------------------- */
function initMobileDrawer() {
  const toggleBtn = document.getElementById('mobileToggleBtn');
  const drawerOverlay = document.getElementById('mobileDrawerOverlay');
  const closeBtn = document.getElementById('mobileDrawerCloseBtn');

  if (!toggleBtn || !drawerOverlay) return;

  function openDrawer() {
    drawerOverlay.classList.add('active');
    toggleBtn.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
    if (closeBtn) closeBtn.focus();
  }

  function closeDrawer() {
    drawerOverlay.classList.remove('active');
    toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  toggleBtn.addEventListener('click', openDrawer);
  if (closeBtn) closeBtn.addEventListener('click', closeDrawer);

  drawerOverlay.addEventListener('click', (e) => {
    if (e.target === drawerOverlay) closeDrawer();
  });

  drawerOverlay.querySelectorAll('.mobile-drawer-link').forEach(link => {
    link.addEventListener('click', closeDrawer);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawerOverlay.classList.contains('active')) {
      closeDrawer();
      toggleBtn.focus();
    }
  });
}

/* --------------------------------------------------------------------------
   3. INFRASTRUCTURE SHOWCASE (DYNAMIC TABS)
   -------------------------------------------------------------------------- */
const defaultInfraData = {
  science: {
    title: 'Advanced Science & Practical Labs',
    desc: 'Equipped with individual workstations, apparatus, chemical safety hoods, and optical instruments for U.P. Board physics, chemistry, and biology practicals.',
    img: 'assets/images/science-lab.jpg',
    tags: ['Individual Practical Desks', 'U.P. Board Certified', 'Experienced Lab Mentors']
  },
  digital: {
    title: 'Smart Digital Classrooms & Computer Wing',
    desc: 'Smart interactive panels, digital projectors, and a modern computer lab for computing and digital literacy at Vidya Nagar, Civil Lines, Basti.',
    img: 'assets/images/digital-classroom.jpg',
    tags: ['Interactive Smart Panels', 'Computer Lab', 'High-Speed Internet']
  },
  campus: {
    title: 'Campus Grounds & Sports Area',
    desc: 'Spacious campus environment with volleyball, badminton, cricket practice pitch, athletic tracks, and 24/7 security at Vidya Nagar, Civil Lines, Basti.',
    img: 'assets/images/hero-campus.jpg',
    tags: ['Playground & Sports', 'Green Campus', '24/7 CCTV Security']
  },
  toppers: {
    title: 'Annual Merit Felicitation Ceremony',
    desc: 'Annual honor ceremonies celebrating U.P. Board High School & Intermediate district rankers and meritorious students with awards and scholarships.',
    img: 'assets/images/toppers-award.jpg',
    tags: ['Medals & Merit Awards', 'Merit Scholarships', 'Teacher Mentorship']
  }
};

function initInfrastructureTabs() {
  const infraData = (window.dbInfraData && Object.keys(window.dbInfraData).length > 0)
    ? window.dbInfraData
    : defaultInfraData;

  const tabs = Array.from(document.querySelectorAll('.infra-showcase-tab'));
  const img = document.getElementById('infraShowcaseImg');
  const title = document.getElementById('infraShowcaseTitle');
  const desc = document.getElementById('infraShowcaseDesc');
  const tagsWrap = document.getElementById('infraShowcaseTags');
  const showcaseBox = document.querySelector('.infra-showcase-box');
  const tabsContainer = document.querySelector('.infra-tabs-clean');

  if (!tabs.length || !img || !title || !desc) return;

  const contentPanel = showcaseBox ? showcaseBox.querySelector('.infra-showcase-content') : null;
  let progressFill = null;
  if (showcaseBox) {
    let progressTrack = showcaseBox.querySelector('.infra-auto-progress');
    if (!progressTrack) {
      progressTrack = createEl('div', { class: 'infra-auto-progress', 'aria-hidden': 'true' }, [
        createEl('div', { class: 'infra-auto-progress-fill' })
      ]);
      showcaseBox.appendChild(progressTrack);
    }
    progressFill = progressTrack.querySelector('.infra-auto-progress-fill');
  }

  const tabKeys = tabs.map(t => t.getAttribute('data-tab')).filter(Boolean);
  let currentIndex = 0;
  let autoTimer = null;
  let switchTimer = null;
  const slideDuration = 5000;
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function resetProgressBar() {
    if (!progressFill || prefersReducedMotion) return;
    progressFill.classList.remove('running');
    void progressFill.offsetWidth;
    progressFill.classList.add('running');
  }

  function switchTab(index, isUserAction = false) {
    currentIndex = index;
    const key = tabKeys[currentIndex];
    const data = infraData[key];
    if (!data) return;

    tabs.forEach((t, idx) => {
      const isSelected = idx === currentIndex;
      t.classList.toggle('active', isSelected);
      t.setAttribute('aria-selected', String(isSelected));
    });

    if (switchTimer) {
      clearTimeout(switchTimer);
      switchTimer = null;
    }

    const targetSrc = resolveMediaSrc(data.img);
    const applyContent = () => {
      title.textContent = data.title || '';
      desc.textContent = data.desc || '';
      if (tagsWrap) {
        const tagNodes = (Array.isArray(data.tags) ? data.tags : []).map(t =>
          createEl('div', { class: 'infra-tag-item' }, [createCheckSvg(), String(t)])
        );
        tagsWrap.replaceChildren(...tagNodes);
      }
      if (contentPanel) contentPanel.classList.remove('is-fading');
      img.alt = data.title || 'Campus Infrastructure';
      if (targetSrc && img.getAttribute('src') !== targetSrc) {
        const loader = new Image();
        loader.onload = () => {
          img.src = targetSrc;
          img.style.opacity = '1';
        };
        loader.onerror = () => {
          img.src = targetSrc;
          img.style.opacity = '1';
        };
        loader.src = targetSrc;
      } else {
        img.style.opacity = '1';
      }
    };

    if (prefersReducedMotion) {
      applyContent();
    } else {
      img.style.opacity = '0.35';
      if (contentPanel) contentPanel.classList.add('is-fading');
      switchTimer = setTimeout(applyContent, 150);
    }

    resetProgressBar();

    if (isUserAction && !prefersReducedMotion) {
      restartAutoPlay();
    }
  }

  function startAutoPlay() {
    if (prefersReducedMotion || tabKeys.length < 2) return;
    stopAutoPlay();
    resetProgressBar();
    autoTimer = setInterval(() => {
      currentIndex = (currentIndex + 1) % tabKeys.length;
      switchTab(currentIndex, false);
    }, slideDuration);
  }

  function stopAutoPlay() {
    if (autoTimer) {
      clearInterval(autoTimer);
      autoTimer = null;
    }
  }

  function restartAutoPlay() {
    stopAutoPlay();
    startAutoPlay();
  }

  tabs.forEach((tab, index) => {
    tab.addEventListener('click', (e) => {
      e.preventDefault();
      switchTab(index, true);
    });
  });

  if (showcaseBox) {
    showcaseBox.addEventListener('mouseenter', stopAutoPlay);
    showcaseBox.addEventListener('mouseleave', startAutoPlay);
  }
  if (tabsContainer) {
    tabsContainer.addEventListener('mouseenter', stopAutoPlay);
    tabsContainer.addEventListener('mouseleave', startAutoPlay);
  }

  startAutoPlay();
}

/* --------------------------------------------------------------------------
   4. TOPPERS FILTER (U.P. BOARD STARS)
   -------------------------------------------------------------------------- */
const defaultToppersData = [
  { name: 'Pooja Verma', score: '98.4%', stream: 'Science PCB', exam: 'U.P. Board Inter (Dist. Rank 2)', dest: 'Civil Lines, Basti', cat: 'science' },
  { name: 'Rohan Gupta', score: '97.8%', stream: 'Commerce', exam: 'U.P. Board Commerce Topper', dest: 'Basti', cat: 'commerce' },
  { name: 'Kavita Yadav', score: '97.0%', stream: 'Commerce', exam: 'U.P. Board Commerce Merit', dest: 'Basti', cat: 'commerce' },
  { name: 'Manoj Singh', score: '96.8%', stream: 'Humanities / Arts', exam: 'U.P. Board Arts Merit', dest: 'Civil Lines, Basti', cat: 'arts' }
];

function initTopperFilters() {
  const toppersData = (window.dbToppersData && window.dbToppersData.length > 0)
    ? window.dbToppersData
    : defaultToppersData;

  const filterTabs = document.querySelectorAll('.topper-filter-tab');
  const grid = document.getElementById('toppersCleanGrid');

  if (!filterTabs.length || !grid) return;

  function render(cat, animate = false) {
    const list = cat === 'all' ? toppersData : toppersData.filter(t => t.cat === cat);
    if (!list.length) {
      const emptyBox = createEl('div', {
        style: 'grid-column: 1 / -1; text-align: center; padding: 36px; color: var(--text-muted); font-size: 0.95rem;',
        text: 'No merit records listed in this category yet.'
      });
      grid.replaceChildren(emptyBox);
      return;
    }

    const cards = list.map((t, idx) => {
      const initial = t.name ? String(t.name).trim().charAt(0).toUpperCase() : 'N';
      const cardAttrs = animate
        ? { class: 'topper-card-clean is-settling', style: `animation-delay: ${Math.min(idx * 35, 140)}ms` }
        : { class: 'topper-card-clean' };
      return createEl('div', cardAttrs, [
        createEl('div', { class: 'topper-card-head' }, [
          createEl('div', { class: 'topper-initials-avatar', text: initial }),
          createEl('span', { class: 'topper-rank-tag', text: t.exam || '' })
        ]),
        createEl('h4', { class: 'topper-name', text: t.name || '' }),
        createEl('div', { class: 'topper-score-highlight', text: t.score || '' }),
        createEl('div', { class: 'topper-stream', text: t.stream || '' }),
        createEl('div', { class: 'topper-college-badge' }, [createPinSvg(), String(t.dest || '')])
      ]);
    });

    grid.replaceChildren(...cards);
  }

  filterTabs.forEach(tab => {
    tab.addEventListener('click', (e) => {
      e.preventDefault();
      filterTabs.forEach(t => {
        t.classList.remove('active');
        t.setAttribute('aria-selected', 'false');
      });
      tab.classList.add('active');
      tab.setAttribute('aria-selected', 'true');
      render(tab.getAttribute('data-cat'), true);
    });
  });

  render('all', false);
}

/* --------------------------------------------------------------------------
   5. ADMISSION APPLICATION MODAL
   -------------------------------------------------------------------------- */
function initAdmissionModal() {
  const modal = document.getElementById('admissionModal');
  const closeBtn = document.getElementById('modalCloseBtn');
  const form = document.getElementById('admissionForm');
  const successState = document.getElementById('modalSuccessState');
  const openButtons = document.querySelectorAll('[data-open-modal]');

  if (!modal) return;
  let lastTrigger = null;

  function showModalError(msg) {
    if (!form) return;
    let errBox = document.getElementById('modalErrorNotice');
    if (!errBox) {
      errBox = createEl('div', { id: 'modalErrorNotice', class: 'inline-alert-error', role: 'alert' });
      form.insertBefore(errBox, form.firstChild);
    }
    errBox.textContent = msg;
  }

  function clearModalError() {
    const errBox = document.getElementById('modalErrorNotice');
    if (errBox) errBox.remove();
  }

  window.openAdmissionModal = function(prefillStream = '') {
    lastTrigger = document.activeElement;
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    clearModalError();

    if (form) {
      form.style.display = 'block';
      form.reset();
    }
    if (successState) {
      successState.style.display = 'none';
      successState.replaceChildren();
    }

    if (prefillStream) {
      const select = document.getElementById('formClass');
      if (select) {
        const needle = prefillStream.toLowerCase();
        for (let i = 0; i < select.options.length; i++) {
          const optText = select.options[i].text.toLowerCase();
          const optVal = select.options[i].value.toLowerCase();
          if ((optVal && needle.includes(optVal)) || optText.includes(needle) || needle.includes(optText)) {
            select.selectedIndex = i;
            break;
          }
        }
      }
    }

    const firstInput = document.getElementById('formName');
    if (firstInput) setTimeout(() => firstInput.focus(), 50);
  };

  window.closeAdmissionModal = function() {
    modal.classList.remove('active');
    document.body.style.overflow = '';
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  };

  openButtons.forEach(b => {
    b.addEventListener('click', (e) => {
      e.preventDefault();
      const stream = b.getAttribute('data-stream') || '';
      window.openAdmissionModal(stream);
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', window.closeAdmissionModal);
  modal.addEventListener('click', (e) => {
    if (e.target === modal) window.closeAdmissionModal();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('active')) {
      window.closeAdmissionModal();
    }
  });

  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      clearModalError();
      const name = document.getElementById('formName').value.trim();
      const phone = document.getElementById('formPhone').value.trim();
      const selectedClass = document.getElementById('formClass').value;

      if (name.length < 2) {
        showModalError('Enter the student full name.');
        return;
      }
      if (!/^[6-9]\d{9}$/.test(phone)) {
        showModalError('Enter a valid 10-digit Indian mobile number.');
        return;
      }
      if (!selectedClass) {
        showModalError('Select an academic class or stream.');
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      submitBtn.textContent = 'Submitting...';
      submitBtn.disabled = true;

      const endpoint = form.getAttribute('action') || ((window.BASE_URL ? window.BASE_URL + '/' : '') + 'api/submit-admission.php');
      const formData = new FormData(form);

      fetch(endpoint, {
        method: 'POST',
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        submitBtn.textContent = 'Submit Admission Form';
        submitBtn.disabled = false;

        if (data.success) {
          form.style.display = 'none';
          if (successState) {
            const closeActionBtn = createEl('button', { type: 'button', class: 'btn btn-primary', text: 'Close' });
            closeActionBtn.addEventListener('click', window.closeAdmissionModal);

            const wrap = createEl('div', { style: 'text-align: center; padding: 12px 0;' }, [
              createEl('div', {
                style: 'width: 48px; height: 48px; border-radius: 50%; background: var(--positive-soft); color: var(--positive); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto;'
              }, [createCheckSvg()]),
              createEl('h3', { style: 'font-size: 1.35rem; margin-bottom: 6px;', text: 'Registration Submitted' }),
              createEl('p', { style: 'font-size: 0.9rem; margin-bottom: 12px;', text: `${data.student_name || ''} (${data.class_applied || ''})` }),
              createEl('div', {
                style: 'background: var(--ochre-soft); color: var(--ochre); font-family: var(--font-mono); font-weight: 500; font-size: 1.05rem; padding: 8px 14px; border-radius: 8px; display: inline-block; margin-bottom: 14px;',
                text: `Registration No: ${data.registration_no || ''}`
              }),
              createEl('p', {
                style: 'font-size: 0.85rem; color: var(--text-muted); margin-bottom: 18px;',
                text: `Our admission office at Vidya Nagar, Civil Lines, Basti will contact you on ${data.phone || ''}.`
              }),
              closeActionBtn
            ]);
            successState.replaceChildren(wrap);
            successState.style.display = 'block';
          }
        } else {
          showModalError(data.error || 'Submission failed. Verify your details and try again.');
        }
      })
      .catch(() => {
        submitBtn.textContent = 'Submit Admission Form';
        submitBtn.disabled = false;
        showModalError('Unable to reach the server. Please verify your connection or call the college helpline.');
      });
    });
  }
}

/* --------------------------------------------------------------------------
   6. PHOTO LIGHTBOX
   -------------------------------------------------------------------------- */
function initAppleLightbox() {
  const lightbox = document.getElementById('appleLightbox');
  const lightboxImg = document.getElementById('lightboxImg');
  const lightboxCaption = document.getElementById('lightboxCaption');
  const closeBtn = document.getElementById('lightboxCloseBtn');

  if (!lightbox || !lightboxImg) return;
  let lastTrigger = null;
  let clearTimer = null;

  function openLightbox(src, caption) {
    if (clearTimer) {
      clearTimeout(clearTimer);
      clearTimer = null;
    }
    lastTrigger = document.activeElement;
    lightboxImg.src = src;
    lightboxImg.alt = caption || 'Campus preview';
    if (lightboxCaption) lightboxCaption.textContent = caption || '';
    lightbox.classList.add('active');
    document.body.style.overflow = 'hidden';
    if (closeBtn) closeBtn.focus();
  }

  function closeLightbox() {
    lightbox.classList.remove('active');
    document.body.style.overflow = '';
    clearTimer = setTimeout(() => {
      if (!lightbox.classList.contains('active')) {
        lightboxImg.removeAttribute('src');
      }
    }, 220);
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  document.querySelectorAll('[data-lightbox-src]').forEach(item => {
    item.addEventListener('click', (e) => {
      e.preventDefault();
      openLightbox(item.getAttribute('data-lightbox-src'), item.getAttribute('data-lightbox-caption') || '');
    });
    item.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openLightbox(item.getAttribute('data-lightbox-src'), item.getAttribute('data-lightbox-caption') || '');
      }
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', closeLightbox);
  lightbox.addEventListener('click', (e) => {
    if (e.target === lightbox || e.target.classList.contains('apple-lightbox-content')) {
      closeLightbox();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && lightbox.classList.contains('active')) {
      closeLightbox();
    }
  });
}

/* --------------------------------------------------------------------------
   7. FIRST-PARTY PUBLIC ANALYTICS & LIVE TELEMETRY
   -------------------------------------------------------------------------- */
function initPublicAnalytics() {
  if (window.location.pathname.includes('/admin')) return;

  const trackEndpoint = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') + '/' : '') + 'api/track.php';

  let visitorId = '';
  try {
    visitorId = localStorage.getItem('nic_vid') || '';
    if (!visitorId) {
      visitorId = 'nic_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
      localStorage.setItem('nic_vid', visitorId);
    }
  } catch (_) {
    visitorId = 'nic_sess_' + Date.now().toString(36);
  }

  let tz = '';
  try {
    tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
  } catch (_) {}

  const urlParams = new URLSearchParams(window.location.search);
  const basePayload = () => ({
    visitor_id: visitorId,
    page_path: window.location.pathname + (window.location.hash || ''),
    page_title: document.title || '',
    referrer: document.referrer || '',
    utm_source: urlParams.get('utm_source') || '',
    utm_medium: urlParams.get('utm_medium') || '',
    timezone: tz,
    language: navigator.language || '',
    screen_res: window.screen ? `${window.screen.width}x${window.screen.height}` : ''
  });

  function sendTelemetry(extra) {
    try {
      const body = JSON.stringify(Object.assign(basePayload(), extra));
      fetch(trackEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body,
        keepalive: true
      }).catch(() => {});
    } catch (_) {}
  }

  // 1. Initial Pageview
  sendTelemetry({ event_type: 'pageview' });

  // 2. Heartbeat every 25s while tab is visible (feeds Live Viewers Now)
  setInterval(() => {
    if (document.visibilityState === 'visible') {
      sendTelemetry({ event_type: 'heartbeat' });
    }
  }, 25000);

  // 3. Click Tracking (Buttons, Nav Links, CTAs, Downloads, Tabs)
  let lastClickStamp = 0;
  document.addEventListener('click', (e) => {
    const target = e.target.closest('a, button, [data-open-modal], [data-lightbox-src], [role="tab"]');
    if (!target) return;
    const now = Date.now();
    if (now - lastClickStamp < 200) return;
    lastClickStamp = now;

    const href = target.getAttribute('href') || '';
    const rawLabel = target.getAttribute('aria-label') || target.textContent || target.getAttribute('data-lightbox-caption') || target.tagName;
    const label = rawLabel.replace(/\s+/g, ' ').trim().slice(0, 120);

    let category = 'CTA / Button';
    let evtType = 'click';
    if (target.hasAttribute('data-open-modal')) {
      category = 'Admissions Modal';
      evtType = 'modal_open';
    } else if (target.hasAttribute('download') || /\.pdf(\?|$)/i.test(href)) {
      category = 'Download';
      evtType = 'download';
    } else if (href.includes('wa.me') || href.includes('whatsapp')) {
      category = 'WhatsApp';
    } else if (href.startsWith('tel:')) {
      category = 'Phone Call';
    } else if (target.matches('[role="tab"]')) {
      category = 'Tab Switch';
    } else if (target.hasAttribute('data-lightbox-src')) {
      category = 'Photo Lightbox';
    } else if (target.matches('.nav-link, .nav-dropdown-item, .mobile-drawer-link')) {
      category = 'Navigation';
    }

    sendTelemetry({
      event_type: evtType,
      event_category: category,
      element_label: label || 'Interactive Control',
      target_url: href.slice(0, 260)
    });
  }, { capture: true });

  // 4. Scroll Depth Milestones (50% and 90%)
  const reached = { 50: false, 90: false };
  window.addEventListener('scroll', () => {
    const total = document.documentElement.scrollHeight - window.innerHeight;
    if (total <= 120) return;
    const pct = Math.round((window.scrollY / total) * 100);
    if (!reached[50] && pct >= 50) {
      reached[50] = true;
      sendTelemetry({ event_type: 'scroll', event_category: 'Engagement', element_label: 'Scrolled 50%' });
    }
    if (!reached[90] && pct >= 90) {
      reached[90] = true;
      sendTelemetry({ event_type: 'scroll', event_category: 'Engagement', element_label: 'Scrolled 90%' });
    }
  }, { passive: true });
}
