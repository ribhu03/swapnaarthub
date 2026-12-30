/**
 * Swapna Art Hub – Main JavaScript
 * Vanilla JS: no jQuery dependency.
 */

(function () {
  'use strict';

  /* ============================================================
     1. Sticky header
     ============================================================ */
  const header = document.querySelector('.site-header');
  const isHome = document.body.classList.contains('home');

  if (header) {
    // Transparent hero header on homepage
    if (isHome) {
      header.classList.add('site-header--hero');
    }

    let lastScroll = 0;
    function onScroll() {
      const y = window.scrollY;
      if (y > 80) {
        header.classList.add('scrolled');
        header.classList.remove('site-header--hero');
      } else {
        header.classList.remove('scrolled');
        if (isHome) header.classList.add('site-header--hero');
      }
      lastScroll = y;
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll(); // run once on load
  }

  /* ============================================================
     2. Mobile nav drawer
     ============================================================ */
  const hamburger = document.querySelector('.site-header__hamburger');
  const drawer    = document.querySelector('.site-nav-drawer');
  const overlay   = document.querySelector('.site-nav-overlay');

  function openNav() {
    if (!drawer) return;
    drawer.classList.add('is-open');
    if (overlay) overlay.classList.add('is-visible');
    if (hamburger) hamburger.classList.add('is-open');
    hamburger && hamburger.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  }

  function closeNav() {
    if (!drawer) return;
    drawer.classList.remove('is-open');
    if (overlay) overlay.classList.remove('is-visible');
    if (hamburger) hamburger.classList.remove('is-open');
    hamburger && hamburger.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  }

  if (hamburger) {
    hamburger.addEventListener('click', function () {
      drawer && drawer.classList.contains('is-open') ? closeNav() : openNav();
    });
  }
  if (overlay) overlay.addEventListener('click', closeNav);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeNav();
  });

  /* ============================================================
     3. Back to top button
     ============================================================ */
  const backTop = document.querySelector('.sah-back-top');
  if (backTop) {
    window.addEventListener('scroll', function () {
      if (window.scrollY > 400) {
        backTop.classList.add('is-visible');
      } else {
        backTop.classList.remove('is-visible');
      }
    }, { passive: true });

    backTop.addEventListener('click', function (e) {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ============================================================
     4. Smooth scroll for in-page anchor links
     ============================================================ */
  document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
    anchor.addEventListener('click', function (e) {
      const href = anchor.getAttribute('href');
      if (href === '#') return;
      const target = document.querySelector(href);
      if (!target) return;
      e.preventDefault();
      const headerH = header ? header.offsetHeight : 80;
      const top = target.getBoundingClientRect().top + window.scrollY - headerH - 24;
      window.scrollTo({ top, behavior: 'smooth' });
    });
  });

  /* ============================================================
     5. Scroll-triggered animations
     ============================================================ */
  const animEls = document.querySelectorAll('.sah-animate');
  if (animEls.length && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      },
      { rootMargin: '0px 0px -60px 0px', threshold: 0.1 }
    );
    animEls.forEach(function (el) { io.observe(el); });
  } else {
    // Fallback: show all immediately
    animEls.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ============================================================
     6. Lazy-load images (native + polyfill via IO)
     ============================================================ */
  const lazyImgs = document.querySelectorAll('img[loading="lazy"]');
  if (!('loading' in HTMLImageElement.prototype) && lazyImgs.length && 'IntersectionObserver' in window) {
    const imgIO = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          const img = entry.target;
          if (img.dataset.src) img.src = img.dataset.src;
          if (img.dataset.srcset) img.srcset = img.dataset.srcset;
          imgIO.unobserve(img);
        }
      });
    });
    lazyImgs.forEach(function (img) { imgIO.observe(img); });
  }

  /* ============================================================
     7. WooCommerce mini-cart fragment refresh
     ============================================================ */
  document.body.addEventListener('wc_fragments_refreshed', updateCartCount);
  document.body.addEventListener('added_to_cart', updateCartCount);

  function updateCartCount() {
    const countEl = document.querySelector('.site-header__cart-count');
    if (!countEl) return;
    // WooCommerce updates fragments via AJAX; the count is typically in a span
    const fragment = document.querySelector('.widget_shopping_cart_content .cart-contents');
    if (fragment) {
      const text = fragment.textContent || '';
      const match = text.match(/\((\d+)\)/);
      if (match) countEl.textContent = match[1];
    }
  }

  /* ============================================================
     8. Hero parallax (subtle)
     ============================================================ */
  const heroBg = document.querySelector('.sah-hero__bg');
  if (heroBg) {
    window.addEventListener('scroll', function () {
      if (window.scrollY < window.innerHeight) {
        heroBg.style.transform = 'translateY(' + (window.scrollY * 0.3) + 'px)';
      }
    }, { passive: true });
  }

  /* ============================================================
     9. Photo gallery (single product) – basic thumbnail switcher
        WooCommerce flex slider handles this but as fallback:
     ============================================================ */
  const thumbs = document.querySelectorAll('.flex-control-thumbs img');
  const mainImg = document.querySelector('.woocommerce-product-gallery__image:first-child img');
  if (thumbs.length && mainImg) {
    thumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        const full = thumb.dataset.full || thumb.src;
        mainImg.src = full;
        thumbs.forEach(function (t) { t.classList.remove('flex-active'); });
        thumb.classList.add('flex-active');
      });
    });
  }

  /* ============================================================
     10. Instagram section placeholder – link to Instagram
     ============================================================ */
  const igItems = document.querySelectorAll('.sah-instagram__item[data-url]');
  igItems.forEach(function (item) {
    const url = item.dataset.url;
    if (url) {
      item.style.cursor = 'pointer';
      item.addEventListener('click', function () {
        window.open(url, '_blank', 'noopener,noreferrer');
      });
    }
  });

  /* ============================================================
     11. Quantity +/- buttons (if added to WC quantity template)
     ============================================================ */
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-qty-action]');
    if (!btn) return;
    const action = btn.dataset.qtyAction;
    const input = btn.closest('.quantity')?.querySelector('input.qty');
    if (!input) return;
    const val = parseInt(input.value, 10) || 1;
    const max = parseInt(input.max, 10) || Infinity;
    const min = parseInt(input.min, 10) || 1;
    if (action === 'plus' && val < max) {
      input.value = val + 1;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    } else if (action === 'minus' && val > min) {
      input.value = val - 1;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });

  /* ============================================================
     12. Mobile nav drawer (new markup selectors)
     ============================================================ */
  const hamburgerNew = document.getElementById('hamburger-btn');
  const drawerNew    = document.getElementById('mobile-nav-drawer');
  const overlayNew   = document.getElementById('mobile-nav-overlay');
  const closeBtn     = document.getElementById('mobile-nav-close');

  function openMobileNav() {
    if (!drawerNew) return;
    drawerNew.removeAttribute('hidden');
    setTimeout(function () { drawerNew.classList.add('is-open'); }, 10);
    if (overlayNew) overlayNew.classList.add('is-visible');
    if (hamburgerNew) {
      hamburgerNew.setAttribute('aria-expanded', 'true');
      hamburgerNew.classList.add('is-open');
    }
    document.body.style.overflow = 'hidden';
    // Focus first menu item
    const firstLink = drawerNew.querySelector('a');
    if (firstLink) firstLink.focus();
  }

  function closeMobileNav() {
    if (!drawerNew) return;
    drawerNew.classList.remove('is-open');
    if (overlayNew) overlayNew.classList.remove('is-visible');
    if (hamburgerNew) {
      hamburgerNew.setAttribute('aria-expanded', 'false');
      hamburgerNew.classList.remove('is-open');
      hamburgerNew.focus();
    }
    document.body.style.overflow = '';
    setTimeout(function () {
      if (!drawerNew.classList.contains('is-open')) {
        drawerNew.setAttribute('hidden', '');
      }
    }, 300);
  }

  if (hamburgerNew) {
    hamburgerNew.addEventListener('click', function () {
      const isOpen = hamburgerNew.getAttribute('aria-expanded') === 'true';
      isOpen ? closeMobileNav() : openMobileNav();
    });
  }
  if (overlayNew) overlayNew.addEventListener('click', closeMobileNav);
  if (closeBtn) closeBtn.addEventListener('click', closeMobileNav);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && drawerNew && drawerNew.classList.contains('is-open')) {
      closeMobileNav();
    }
  });

  /* ============================================================
     13. Back to top (new selector)
     ============================================================ */
  const backToTop = document.getElementById('back-to-top');
  if (backToTop) {
    window.addEventListener('scroll', function () {
      if (window.scrollY > 400) {
        backToTop.removeAttribute('hidden');
      } else {
        backToTop.setAttribute('hidden', '');
      }
    }, { passive: true });

    backToTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ============================================================
     14. Artwork video embed helper (product page)
     ============================================================ */
  function embedVideo(container) {
    if (!container) return;
    const url = container.dataset.videoUrl;
    if (!url) return;

    let embedUrl = '';
    // YouTube
    const yt = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&?/]+)/);
    if (yt) embedUrl = 'https://www.youtube.com/embed/' + yt[1] + '?rel=0';
    // Vimeo
    const vm = url.match(/vimeo\.com\/(\d+)/);
    if (vm) embedUrl = 'https://player.vimeo.com/video/' + vm[1];

    if (!embedUrl) return;
    const iframe = document.createElement('iframe');
    iframe.src = embedUrl;
    iframe.width = '100%';
    iframe.height = '400';
    iframe.frameBorder = '0';
    iframe.allow = 'autoplay; fullscreen; picture-in-picture';
    iframe.allowFullscreen = true;
    iframe.loading = 'lazy';
    container.innerHTML = '';
    container.appendChild(iframe);
  }

  document.querySelectorAll('.sah-artwork-video[data-video-url]').forEach(embedVideo);

})();
