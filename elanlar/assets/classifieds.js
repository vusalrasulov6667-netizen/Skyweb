/* SkyWeb Satış Elanları — front-end behaviour */
(function () {
  'use strict';

  /* ---------- Translation helper (dynamic strings) ---------- */
  function T(text) {
    if (window.SkyI18n && typeof window.SkyI18n.tr === 'function') {
      return window.SkyI18n.tr(text);
    }
    return text;
  }

  /* ---------- Language dropdown ---------- */
  var langDropdown = document.getElementById('sky-lang-selector');
  if (langDropdown) {
    var langBtn = langDropdown.querySelector('.sky-lang-btn');
    if (langBtn) {
      langBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = langDropdown.classList.toggle('open');
        langBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
    document.addEventListener('click', function (e) {
      if (!langDropdown.contains(e.target)) {
        langDropdown.classList.remove('open');
        if (langBtn) langBtn.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && langDropdown.classList.contains('open')) {
        langDropdown.classList.remove('open');
        if (langBtn) { langBtn.setAttribute('aria-expanded', 'false'); langBtn.focus(); }
      }
    });
  }

  /* ---------- Mobile navigation ---------- */
  var burger = document.getElementById('elBurger');
  var mobileNav = document.getElementById('elMobileNav');
  if (burger && mobileNav) {
    burger.addEventListener('click', function () {
      var open = mobileNav.hasAttribute('hidden');
      if (open) {
        mobileNav.removeAttribute('hidden');
      } else {
        mobileNav.setAttribute('hidden', '');
      }
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* ---------- Toast ---------- */
  var toastTimer = null;
  window.elToast = function (message, type) {
    var el = document.getElementById('elToast');
    if (!el) return;
    el.textContent = message || '';
    el.style.background = type === 'error' ? '#b91c1c' : (type === 'success' ? '#047857' : '#0b1b33');
    el.classList.add('is-show');
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('is-show'); }, 2600);
  };

  /* ---------- Confirm forms ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form && form.getAttribute && form.getAttribute('data-confirm')) {
      if (!window.confirm(T(form.getAttribute('data-confirm')))) {
        e.preventDefault();
      }
    }
  });

  /* ---------- Auto-submit selects ---------- */
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      if (el.form) el.form.submit();
    });
  });

  /* ---------- Close user menu on outside click ---------- */
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.el-usermenu[open]').forEach(function (d) {
      if (!d.contains(e.target)) d.removeAttribute('open');
    });
  });

  /* ---------- Favourite buttons ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-fav-ad]') : null;
    if (!btn) return;
    e.preventDefault();
    var adId = btn.getAttribute('data-fav-ad');
    var csrf = btn.getAttribute('data-csrf') || (window.EL_CSRF || '');
    var fd = new FormData();
    fd.append('action', 'favorite');
    fd.append('ad_id', adId);
    fd.append('csrf', csrf);
    btn.disabled = true;
    fetch(btn.getAttribute('data-endpoint') || (window.EL_AJAX || 'ajax.php'), {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (res) {
      btn.disabled = false;
      if (!res || !res.ok) {
        if (res && res.login) {
          window.location.href = res.login_url || 'auth/login.php';
          return;
        }
        window.elToast((res && res.error) || T('Xəta baş verdi'), 'error');
        return;
      }
      var active = !!res.favorited;
      document.querySelectorAll('[data-fav-ad="' + adId + '"]').forEach(function (b) {
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
        var svg = b.querySelector('svg');
        if (svg) svg.setAttribute('fill', active ? 'currentColor' : 'none');
        if (b.classList.contains('el-fav-btn')) {
          var label = b.querySelector('span');
          if (label) label.textContent = active ? T('Seçilmişlərdə') : T('Seçilmişlərə əlavə et');
        }
        if (b.classList.contains('el-fav')) {
          b.setAttribute('aria-label', active ? T('Seçilmişlərdən çıxar') : T('Seçilmişlərə əlavə et'));
        }
      });
      window.elToast(active ? T('Seçilmişlərə əlavə edildi') : T('Seçilmişlərdən çıxarıldı'), 'success');
    }).catch(function () {
      btn.disabled = false;
      window.elToast(T('Şəbəkə xətası. Yenidən cəhd edin.'), 'error');
    });
  });

  /* ---------- Gallery ---------- */
  document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
    var data;
    try { data = JSON.parse(gallery.getAttribute('data-gallery') || '[]'); } catch (err) { data = []; }
    if (!data.length) return;
    var mainImg = gallery.querySelector('[data-gallery-main]');
    var counter = gallery.querySelector('[data-gallery-counter]');
    var thumbs = Array.prototype.slice.call(gallery.querySelectorAll('[data-gallery-thumb]'));
    var index = 0;

    function show(i) {
      if (i < 0) i = data.length - 1;
      if (i >= data.length) i = 0;
      index = i;
      if (mainImg) mainImg.src = data[index];
      if (counter) counter.textContent = (index + 1) + ' / ' + data.length;
      thumbs.forEach(function (t, ti) { t.classList.toggle('is-active', ti === index); });
    }

    var prev = gallery.querySelector('[data-gallery-prev]');
    var next = gallery.querySelector('[data-gallery-next]');
    if (prev) prev.addEventListener('click', function () { show(index - 1); });
    if (next) next.addEventListener('click', function () { show(index + 1); });
    thumbs.forEach(function (t, ti) { t.addEventListener('click', function () { show(ti); }); });
    if (data.length <= 1) {
      if (prev) prev.style.display = 'none';
      if (next) next.style.display = 'none';
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'ArrowRight') show(index + 1);
    });
  });

  /* ---------- Phone reveal ---------- */
  document.querySelectorAll('[data-reveal-phone]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var phone = btn.getAttribute('data-reveal-phone') || '';
      var wrap = btn.parentElement;
      if (!wrap) return;
      var a = document.createElement('a');
      a.className = 'el-phone-number';
      a.href = 'tel:' + phone.replace(/[^+0-9]/g, '');
      a.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2z"/></svg>' + phone.replace(/[<>&"]/g, '');
      btn.replaceWith(a);
    });
  });

  /* ---------- Copy link ---------- */
  document.querySelectorAll('[data-copy-link]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy-link') || window.location.href;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () { window.elToast(T('Link kopyalandı'), 'success'); });
      } else {
        window.prompt(T('Linki kopyalayın:'), text);
      }
    });
  });

  /* ---------- Post ad: category → subcategory ---------- */
  var catSelect = document.getElementById('adCategory');
  var subSelect = document.getElementById('adSubcategory');
  if (catSelect && subSelect && window.EL_CATEGORIES) {
    function fillSubs() {
      var cat = catSelect.value;
      var subs = (window.EL_CATEGORIES[cat] && window.EL_CATEGORIES[cat].subs) || {};
      var current = subSelect.getAttribute('data-selected') || subSelect.value;
      subSelect.innerHTML = '';
      var first = document.createElement('option');
      first.value = '';
      first.textContent = T('Alt kateqoriya seçin');
      subSelect.appendChild(first);
      Object.keys(subs).forEach(function (slug) {
        var o = document.createElement('option');
        o.value = slug;
        o.textContent = subs[slug];
        if (slug === current) o.selected = true;
        subSelect.appendChild(o);
      });
    }
    catSelect.addEventListener('change', function () {
      subSelect.setAttribute('data-selected', '');
      fillSubs();
    });
    fillSubs();
  }

  /* ---------- Post ad: price type toggle ---------- */
  var priceType = document.getElementById('adPriceType');
  var priceInput = document.getElementById('adPrice');
  if (priceType && priceInput) {
    function syncPrice() {
      var t = priceType.value;
      var disable = (t === 'free' || t === 'exchange');
      priceInput.disabled = disable;
      if (disable) priceInput.value = '';
      priceInput.closest('.el-form-row').style.opacity = disable ? '.55' : '1';
    }
    priceType.addEventListener('change', syncPrice);
    syncPrice();
  }

  /* ---------- Post ad: image picker & previews ---------- */
  var dropzone = document.getElementById('elDropzone');
  var fileInput = document.getElementById('adImages');
  var previews = document.getElementById('elPhotoPreviews');
  if (dropzone && fileInput && previews) {
    var maxFiles = parseInt(dropzone.getAttribute('data-max') || '10', 10);
    var selected = [];

    function syncInput() {
      if (!window.DataTransfer) return;
      try {
        var dt = new DataTransfer();
        selected.forEach(function (f) { dt.items.add(f); });
        fileInput.files = dt.files;
      } catch (e) { /* older browsers: leave native selection */ }
    }
    function render() {
      previews.innerHTML = '';
      selected.forEach(function (file, i) {
        var url = URL.createObjectURL(file);
        var box = document.createElement('div');
        box.className = 'el-photo-preview';
        var img = document.createElement('img');
        img.src = url;
        img.alt = file.name;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.innerHTML = '×';
        btn.setAttribute('aria-label', T('Şəkli sil'));
        btn.addEventListener('click', function () {
          selected.splice(i, 1);
          syncInput();
          render();
        });
        box.appendChild(img);
        box.appendChild(btn);
        previews.appendChild(box);
      });
    }
      function addFiles(files) {
      Array.prototype.slice.call(files).forEach(function (f) {
        if (selected.length >= maxFiles) {
          window.elToast(T('Maksimum {n} şəkil əlavə etmək olar').replace('{n}', maxFiles), 'error');
          return;
        }
        if (!/^image\/(jpeg|png|webp|gif)$/.test(f.type)) {
          window.elToast(T('Yalnız JPG, PNG, WEBP və GIF şəkilləri'), 'error');
          return;
        }
        if (f.size > 5 * 1024 * 1024) {
          window.elToast(T('Şəklin ölçüsü 5 MB-dan çox olmamalıdır'), 'error');
          return;
        }
        selected.push(f);
      });
      syncInput();
      render();
    }
    dropzone.addEventListener('click', function () { fileInput.click(); });
    dropzone.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); }
    });
    fileInput.addEventListener('change', function () {
      if (fileInput.files && fileInput.files.length) addFiles(fileInput.files);
    });
    ['dragenter', 'dragover'].forEach(function (ev) {
      dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.add('is-drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.remove('is-drag'); });
    });
    dropzone.addEventListener('drop', function (e) {
      if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files);
    });
  }

  /* ---------- Filter toggle (mobile) ---------- */
  var filterToggle = document.getElementById('elFilterToggle');
  var sidebar = document.getElementById('elSidebar');
  if (filterToggle && sidebar) {
    filterToggle.addEventListener('click', function () {
      var collapsed = sidebar.classList.toggle('is-collapsed');
      filterToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      filterToggle.querySelector('span').textContent = collapsed ? T('Filtrləri göstər') : T('Filtrləri gizlət');
    });
  }
})();
