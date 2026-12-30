/**
 * Swapna Art Hub – Gallery JavaScript
 * Client-side filtering, URL hash sync, lightbox, and load more for the gallery page.
 */

(function () {
  'use strict';

  /* ============================================================
     Config
     ============================================================ */
  const cfg         = window.sahGallery || {};
  const ajaxUrl     = cfg.ajaxUrl || (window.sahData && window.sahData.ajaxUrl) || '';
  const nonce       = cfg.nonce  || (window.sahData && window.sahData.nonce)  || '';

  /* ============================================================
     1. Filter bar
     CSS-based client filtering with debounced search.
     ============================================================ */
  // Support both legacy and new markup selectors.
  const filterBtns    = document.querySelectorAll('.sah-gallery-filter-btn, .sah-filter-tab');
  const galleryItems  = document.querySelectorAll('.sah-gallery-card, .sah-gallery__item, .sah-gallery-item');
  const galleryGrid   = document.querySelector('#gallery-grid, .sah-gallery__grid, .sah-gallery-grid--masonry');
  const searchInput   = document.querySelector('#gallery-search, .sah-gallery-search input');
  const catSelect     = document.querySelector('#gallery-cat-filter');
  const loadMoreBtn   = document.querySelector('#load-more-btn, .sah-gallery-load-more button');
  const noResultsMsg  = document.querySelector('#gallery-empty, .sah-gallery__empty');
  const countEl       = document.querySelector('#gallery-count, .sah-gallery-results-count');
  const clearBtn      = document.querySelector('#gallery-clear-filters');

  let activeCategory = '';
  let activeStatus   = 'all';
  let searchQuery    = '';
  let currentPage    = 1;
  let isLoading      = false;

  /* ============================================================
     Read / write URL hash state
     ============================================================ */
  function readHash() {
    const hash = window.location.hash.replace('#', '');
    if (!hash) return;
    hash.split('&').forEach(function (part) {
      const kv = part.split('=');
      const k  = kv[0];
      const v  = kv[1] ? decodeURIComponent(kv[1]) : '';
      if (k === 'cat')      activeCategory = v;
      if (k === 'status')   activeStatus   = v || 'all';
      if (k === 'q')        searchQuery    = v;
    });
  }

  function writeHash() {
    const parts = [];
    if (activeCategory)          parts.push('cat='    + encodeURIComponent(activeCategory));
    if (activeStatus !== 'all')  parts.push('status=' + encodeURIComponent(activeStatus));
    if (searchQuery)             parts.push('q='      + encodeURIComponent(searchQuery));
    const hash = parts.length ? '#' + parts.join('&') : location.pathname + location.search;
    history.replaceState(null, '', parts.length ? '#' + parts.join('&') : ' ');
  }

  /* ============================================================
     Sync UI controls to current state
     ============================================================ */
  function syncUI() {
    // Availability tabs
    filterBtns.forEach(function (btn) {
      const filter = btn.dataset.filter || '';
      const isAvail = btn.closest('.sah-gallery-filter__availability');
      if (isAvail) {
        const matches = (filter === activeStatus) || (filter === 'all' && activeStatus === 'all');
        btn.classList.toggle('active', matches);
        btn.setAttribute('aria-pressed', matches ? 'true' : 'false');
      }
    });

    // Category select
    if (catSelect && activeCategory) catSelect.value = activeCategory;

    // Search input
    if (searchInput && searchQuery) searchInput.value = searchQuery;
  }

  /* ============================================================
     Filter items (client-side)
     ============================================================ */
  function filterItems() {
    const items = galleryGrid
      ? galleryGrid.querySelectorAll('.sah-gallery-card, .sah-gallery__item')
      : galleryItems;

    if (!items.length) return;

    let visible = 0;
    items.forEach(function (item) {
      const cats  = (item.dataset.categories || item.dataset.category || '').split(' ');
      const avail = item.dataset.availability || item.dataset.status || 'available';
      const title = (item.dataset.title || (item.querySelector('.sah-gallery-card__title, .sah-artwork-card__title') || {}).textContent || '').toLowerCase();

      const matchCat    = !activeCategory || cats.includes(activeCategory);
      const matchStatus = activeStatus === 'all' || avail === activeStatus;
      const matchSearch = !searchQuery || title.includes(searchQuery);

      const show = matchCat && matchStatus && matchSearch;
      item.classList.toggle('is-hidden', !show);

      if (show) visible++;
    });

    if (noResultsMsg) {
      if (visible === 0) {
        noResultsMsg.removeAttribute('hidden');
      } else {
        noResultsMsg.setAttribute('hidden', '');
      }
    }

    if (countEl) {
      countEl.textContent = visible + ' ' + (visible === 1 ? (cfg.strings && cfg.strings.artwork || 'artwork') : (cfg.strings && cfg.strings.artworks || 'artworks'));
    }

    writeHash();
  }

  /* ============================================================
     Availability filter tabs
     ============================================================ */
  filterBtns.forEach(function (btn) {
    const isAvailBtn = btn.closest('.sah-gallery-filter__availability');
    if (!isAvailBtn) return;

    btn.addEventListener('click', function () {
      activeStatus = btn.dataset.filter || 'all';
      filterBtns.forEach(function (b) {
        if (b.closest('.sah-gallery-filter__availability')) {
          b.classList.remove('active');
          b.setAttribute('aria-pressed', 'false');
        }
      });
      btn.classList.add('active');
      btn.setAttribute('aria-pressed', 'true');
      filterItems();
    });
  });

  /* ============================================================
     Category dropdown
     ============================================================ */
  if (catSelect) {
    catSelect.addEventListener('change', function () {
      activeCategory = catSelect.value;
      filterItems();
    });
  }

  /* ============================================================
     Search with debounce
     ============================================================ */
  if (searchInput) {
    var debounceTimer;
    searchInput.addEventListener('input', function () {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(function () {
        searchQuery = searchInput.value.trim().toLowerCase();
        filterItems();
      }, 280);
    });
  }

  /* ============================================================
     Clear filters button
     ============================================================ */
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      activeCategory = '';
      activeStatus   = 'all';
      searchQuery    = '';
      if (searchInput) searchInput.value = '';
      if (catSelect)   catSelect.value   = '';
      syncUI();
      filterItems();
    });
  }

  /* ============================================================
     Init – restore from hash then apply
     ============================================================ */
  readHash();
  syncUI();
  filterItems();

  /* ============================================================
     2. Load more (AJAX)
     ============================================================ */
  if (loadMoreBtn) {
    loadMoreBtn.addEventListener('click', function () {
      if (isLoading) return;
      isLoading = true;
      currentPage++;

      const maxPages = parseInt(loadMoreBtn.dataset.max, 10) || 1;
      const originalText = loadMoreBtn.textContent;
      loadMoreBtn.textContent = (cfg.strings && cfg.strings.loading) || 'Loading…';
      loadMoreBtn.disabled = true;

      const data = new FormData();
      data.append('action', 'sah_load_more_products');
      data.append('nonce', nonce);
      data.append('page', currentPage);
      data.append('category', activeCategory);
      data.append('availability', activeStatus);

      fetch(ajaxUrl, { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (resp) {
          if (resp.success && resp.data && resp.data.html) {
            var tmp = document.createElement('div');
            tmp.innerHTML = resp.data.html;
            var newItems = tmp.querySelectorAll('.sah-gallery-card');
            newItems.forEach(function (el) {
              if (galleryGrid) galleryGrid.appendChild(el);
            });

            // Re-apply filters to new items.
            filterItems();

            // Reinit lightbox on new items.
            if (typeof Fancybox !== 'undefined') {
              Fancybox.bind('[data-fancybox="gallery"]');
            }
          }

          if (currentPage >= maxPages) {
            loadMoreBtn.textContent = (cfg.strings && cfg.strings.noMore) || 'All artworks loaded';
            loadMoreBtn.disabled = true;
          } else {
            loadMoreBtn.textContent = (cfg.strings && cfg.strings.loadMore) || 'Load More Artworks';
            loadMoreBtn.disabled = false;
          }
        })
        .catch(function () {
          loadMoreBtn.textContent = originalText;
          loadMoreBtn.disabled = false;
          currentPage--;
        })
        .finally(function () {
          isLoading = false;
        });
    });
  }

  /* ============================================================
     3. Render a card from REST response data
     ============================================================ */
  function renderCard(item) {
    const isSold = item.is_sold;
    const article = document.createElement('article');
    article.className = 'sah-gallery__item' + (isSold ? ' sah-gallery__item--sold' : '');
    article.dataset.category = (item.categories || []).join(' ');
    article.dataset.status   = isSold ? 'sold' : 'available';

    const imgHtml = item.image_url
      ? '<img src="' + escHtml(item.image_url) + '" alt="' + escHtml(item.title) + '" loading="lazy" width="600" height="600">'
      : '<div class="sah-artwork-card__image sah-artwork-card__image--placeholder"></div>';

    const soldBadge = isSold ? '<span class="sah-sold-badge" aria-label="Sold">SOLD</span>' : '';
    const priceHtml = isSold
      ? '<span class="sah-artwork-card__price sah-artwork-card__price--sold">SOLD</span>'
      : (item.price_formatted ? '<span class="sah-artwork-card__price">' + escHtml(item.price_formatted) + '</span>' : '');

    article.innerHTML =
      '<a href="' + escHtml(item.permalink) + '" class="sah-gallery__item-link">' +
        '<div class="sah-artwork-card__image">' +
          soldBadge +
          imgHtml +
        '</div>' +
        '<div class="sah-artwork-card__info">' +
          '<h3 class="sah-artwork-card__title">' + escHtml(item.title) + '</h3>' +
          priceHtml +
        '</div>' +
      '</a>';

    return article;
  }

  /* ============================================================
     4. Lightbox init (Fancybox – loaded on gallery template only)
     ============================================================ */
  function initLightbox() {
    if (typeof Fancybox === 'undefined') return;
    Fancybox.bind('[data-fancybox="gallery"]', {
      Toolbar: {
        display: {
          left:   ['infobar'],
          middle: [],
          right:  ['slideshow', 'thumbs', 'close'],
        },
      },
      Images: { zoom: true },
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLightbox);
  } else {
    initLightbox();
  }

  /* ============================================================
     5. Utility
     ============================================================ */
  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

})();
