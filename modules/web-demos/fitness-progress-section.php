<?php
/**
 * SkyGym — «Nəticəni izlə» bölməsi.
 * Şəxsi foto jurnalı: qeydlər yalnız sahibinə görünür.
 */

require_once __DIR__ . '/../../config/fitness-progress.php';

$fpLang = current_lang();
$fpT = fp_text($fpLang);
$fpIdentity = fp_identity();
$fpEntries = fp_entries($fpIdentity['key']);
$fpHas = $fpIdentity['key'] !== '';
?>
<section id="progress">
  <div class="section-head">
    <h2><?= e($fpT['title']) ?></h2>
    <p><?= e($fpT['sub']) ?></p>
  </div>

<?php if (!$fpHas): ?>
  <div class="fp-locked">
    <div class="fp-lock-ico" aria-hidden="true">🔒</div>
    <h3><?= e($fpT['guest_title']) ?></h3>
    <p><?= e($fpT['guest_note']) ?></p>
    <div class="fp-locked-actions">
      <a href="#join" class="btn-nav"><?= e($fpT['join_btn']) ?></a>
      <a href="../../auth/login.php" class="fp-ghost-btn"><?= e($fpT['login_btn']) ?></a>
    </div>
  </div>
<?php else: ?>

  <div class="fp-form-card">
    <div class="fp-form-head">
      <h3><?= e($fpT['form_title']) ?></h3>
      <span class="fp-private">🔒 <?= e($fpT['privacy']) ?></span>
    </div>

    <form id="fpForm" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="fp-photo-row">
        <div class="fp-photo-box" id="fpPhotoBox">
          <video id="fpVideo" playsinline muted autoplay hidden></video>
          <img id="fpPreview" alt="" hidden>
          <div class="fp-photo-empty" id="fpPhotoEmpty">
            <span aria-hidden="true">📷</span>
            <small><?= e($fpT['photo_lbl']) ?></small>
          </div>
        </div>
        <div class="fp-photo-side">
          <button type="button" class="fp-btn" data-fp="open"><?= e($fpT['cam_open']) ?></button>
          <button type="button" class="fp-btn fp-btn-accent" data-fp="shot" hidden><?= e($fpT['cam_shot']) ?></button>
          <button type="button" class="fp-btn fp-btn-ghost" data-fp="stop" hidden><?= e($fpT['cam_stop']) ?></button>
          <label class="fp-btn fp-btn-ghost fp-file">
            <?= e($fpT['file_pick']) ?>
            <input type="file" id="fpFile" accept="image/*" capture="user" hidden>
          </label>
          <p class="fp-hint"><?= e($fpT['cam_hint']) ?></p>
        </div>
      </div>

      <div class="fp-fields">
        <label class="fp-field">
          <span><?= e($fpT['f_weight']) ?></span>
          <input type="number" name="weight" step="0.1" min="25" max="350" inputmode="decimal" required placeholder="72.5">
        </label>
        <label class="fp-field">
          <span><?= e($fpT['f_height']) ?></span>
          <input type="number" name="height" step="1" min="90" max="250" inputmode="numeric" required placeholder="178">
        </label>
        <label class="fp-field">
          <span><?= e($fpT['f_age']) ?></span>
          <input type="number" name="age" step="1" min="10" max="100" inputmode="numeric" required placeholder="27">
        </label>
        <label class="fp-field">
          <span><?= e($fpT['f_date']) ?></span>
          <input type="date" name="date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required>
        </label>
        <label class="fp-field fp-field-wide">
          <span><?= e($fpT['f_note']) ?></span>
          <input type="text" name="note" maxlength="160" placeholder="—">
        </label>
      </div>

      <button type="submit" class="fp-save" id="fpSave"><?= e($fpT['save']) ?></button>
      <p class="fp-msg" id="fpMsg" role="status" hidden></p>
    </form>
  </div>

  <div class="fp-stats" id="fpStats"><?= fp_stats_html($fpEntries, $fpLang) ?></div>
  <div class="fp-months" id="fpMonths"><?= fp_months_html($fpEntries, $fpLang) ?></div>
  <div class="fp-grid" id="fpGrid"><?= fp_cards_html($fpEntries, $fpLang) ?></div>
  <p class="fp-empty" id="fpEmpty"<?= $fpEntries ? ' hidden' : '' ?>><?= e($fpT['empty']) ?></p>

<?php endif; ?>
</section>

<style>
  #progress { scroll-margin-top: 90px; }
  .fp-locked {
    text-align: center; background: var(--sky-card); border: 1px solid var(--border-glass);
    border-radius: 18px; padding: 34px 22px; max-width: 620px; margin: 0 auto;
  }
  .fp-lock-ico {
    width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center;
    margin: 0 auto 12px; background: rgba(255,255,255,.06); border: 1px solid var(--border-glass);
    font-size: 21px;
  }
  .fp-locked h3 { font-family: var(--font-heading); font-size: 17px; margin-bottom: 8px; color: #fff; }
  .fp-locked p { font-size: 13px; color: var(--text-muted); margin-bottom: 18px; }
  .fp-locked-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
  .fp-ghost-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 12px;
    border: 1px solid var(--border-glass); color: var(--text-muted); font-size: 13px; font-weight: 700;
    text-decoration: none; transition: all .16s ease;
  }
  .fp-ghost-btn:hover { color: #fff; border-color: var(--neon-cyan); }

  .fp-form-card {
    background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 18px;
    padding: 20px; margin-bottom: 22px;
  }
  .fp-form-head { display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
  .fp-form-head h3 { font-family: var(--font-heading); font-size: 16px; color: #fff; margin: 0; }
  .fp-private { font-size: 11.5px; color: var(--text-muted); max-width: 62ch; }

  .fp-photo-row { display: grid; grid-template-columns: minmax(0, 260px) 1fr; gap: 16px; margin-bottom: 16px; }
  .fp-photo-box {
    position: relative; aspect-ratio: 4 / 3; border-radius: 14px; overflow: hidden;
    background: rgba(0,0,0,.32); border: 1px dashed var(--border-glass); display: grid; place-items: center;
  }
  .fp-photo-box video, .fp-photo-box img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .fp-photo-empty { display: grid; place-items: center; gap: 6px; color: var(--text-muted); }
  .fp-photo-empty span { font-size: 26px; opacity: .8; }
  .fp-photo-empty small { font-size: 11px; letter-spacing: .04em; text-transform: uppercase; }
  .fp-photo-empty[hidden] { display: none; }
  .fp-photo-side { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; }
  .fp-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 9px 16px; border-radius: 11px; border: 1px solid var(--border-glass);
    background: rgba(255,255,255,.05); color: #e6f2ff; font-size: 12.5px; font-weight: 700;
    cursor: pointer; transition: all .16s ease; font-family: inherit;
  }
  .fp-btn:hover { border-color: var(--neon-cyan); color: #fff; }
  .fp-btn[hidden] { display: none; }
  .fp-btn-accent { background: var(--neon-cyan); border-color: var(--neon-cyan); color: #001414; box-shadow: 0 0 18px var(--neon-glow); }
  .fp-btn-accent:hover { color: #001414; filter: brightness(1.05); }
  .fp-btn-ghost { background: transparent; }
  .fp-file { cursor: pointer; }
  .fp-hint { font-size: 11px; color: var(--text-muted); margin: 2px 0 0; max-width: 34ch; line-height: 1.5; }

  .fp-fields { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
  .fp-field { display: flex; flex-direction: column; gap: 5px; font-size: 11.5px; color: var(--text-muted); font-weight: 700; }
  .fp-field-wide { grid-column: span 4; }
  .fp-field input {
    background: rgba(0,0,0,.35); border: 1px solid var(--border-glass); border-radius: 10px;
    padding: 9px 12px; color: #fff; font-size: 13px; font-family: inherit; width: 100%;
  }
  .fp-field input:focus { outline: none; border-color: var(--neon-cyan); box-shadow: 0 0 0 2px var(--neon-glow); }
  .fp-field input::-webkit-calendar-picker-indicator { filter: invert(.8); }

  .fp-save {
    width: 100%; padding: 12px 18px; border-radius: 12px; border: 1px solid var(--neon-cyan);
    background: var(--neon-cyan); color: #001414; font-size: 13.5px; font-weight: 800;
    cursor: pointer; font-family: inherit; transition: filter .16s ease;
  }
  .fp-save:hover { filter: brightness(1.06); }
  .fp-save:disabled { opacity: .65; cursor: default; }
  .fp-msg { margin: 10px 0 0; font-size: 12.5px; color: var(--electric-lime); }
  .fp-msg.bad { color: #f87171; }

  .fp-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
  .fp-stat {
    background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 12px;
    padding: 10px 14px; display: flex; flex-direction: column; gap: 2px;
  }
  .fp-stat span { font-size: 10.5px; color: var(--text-muted); letter-spacing: .04em; text-transform: uppercase; }
  .fp-stat strong { font-size: 16px; color: #fff; font-family: var(--font-heading); }
  .fp-stat.down strong { color: var(--electric-lime); }
  .fp-stat.up strong { color: #fbbf24; }

  .fp-months { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
  .fp-month {
    display: inline-flex; align-items: center; gap: 8px; padding: 7px 13px; border-radius: 999px;
    border: 1px solid var(--border-glass); background: rgba(255,255,255,.04); color: var(--text-muted);
    font-size: 11.5px; font-weight: 700; cursor: pointer; font-family: inherit; transition: all .16s ease;
  }
  .fp-month b { font-weight: 800; }
  .fp-month span { opacity: .7; }
  .fp-month i { font-style: normal; font-weight: 800; }
  .fp-month i.down { color: var(--electric-lime); }
  .fp-month i.up { color: #fbbf24; }
  .fp-month:hover { color: #fff; border-color: var(--neon-cyan); }
  .fp-month.active { background: var(--neon-cyan); border-color: var(--neon-cyan); color: #001414; }
  .fp-month.active i { color: #001414; }

  .fp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 16px; }
  .fp-card {
    background: var(--sky-card); border: 1px solid var(--border-glass); border-radius: 16px;
    overflow: hidden; display: flex; flex-direction: column;
  }
  .fp-card[hidden] { display: none; }
  .fp-shot { display: block; background: #000; }
  .fp-shot img { width: 100%; height: auto; display: block; object-fit: cover; max-height: 320px; }
  .fp-card-in { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 9px; }
  .fp-card-head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
  .fp-card-head time { font-size: 12px; color: var(--text-muted); }
  .fp-weight { font-family: var(--font-heading); font-size: 17px; color: #fff; }
  .fp-chiprow { display: flex; flex-wrap: wrap; gap: 6px; }
  .fp-chip {
    font-size: 10.5px; font-weight: 700; color: var(--text-muted);
    background: rgba(255,255,255,.05); border: 1px solid var(--border-glass);
    border-radius: 999px; padding: 3px 9px;
  }
  .fp-note { font-size: 12px; color: var(--text-muted); margin: 0; line-height: 1.5; }
  .fp-ai {
    background: rgba(0,229,255,.06); border: 1px solid rgba(0,229,255,.24);
    border-radius: 12px; padding: 11px 13px; display: flex; flex-direction: column; gap: 6px;
  }
  .fp-ai-title { font-size: 11.5px; font-weight: 800; color: var(--neon-cyan); letter-spacing: .03em; }
  .fp-ai-status, .fp-ai-progress { font-size: 12px; color: #d7e6f5; margin: 0; line-height: 1.55; }
  .fp-ai-steps { margin: 0; padding-left: 16px; display: flex; flex-direction: column; gap: 2px; }
  .fp-ai-steps li { font-size: 11.5px; color: var(--text-muted); line-height: 1.5; }
  .fp-ai-note { font-size: 10px; color: var(--text-muted); opacity: .75; margin: 0; }
  .fp-del {
    align-self: flex-start; background: transparent; border: 1px solid rgba(248,113,113,.35);
    color: #f87171; font-size: 11px; font-weight: 700; border-radius: 9px; padding: 6px 12px;
    cursor: pointer; font-family: inherit; transition: all .16s ease;
  }
  .fp-del:hover { background: rgba(248,113,113,.12); }
  .fp-empty { text-align: center; color: var(--text-muted); font-size: 13px; padding: 18px 0 6px; }
  .fp-empty[hidden] { display: none; }

  @media (max-width: 760px) {
    .fp-photo-row { grid-template-columns: 1fr; }
    .fp-photo-box { max-width: 320px; }
    .fp-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fp-field-wide { grid-column: span 2; }
    .fp-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fp-grid { grid-template-columns: 1fr; }
  }
</style>

<?php if ($fpHas): ?>
<script>
(function () {
  var form = document.getElementById('fpForm');
  if (!form) return;

  var state = { photo: '' };
  var video = document.getElementById('fpVideo');
  var preview = document.getElementById('fpPreview');
  var empty = document.getElementById('fpPhotoEmpty');
  var canvas = document.createElement('canvas');
  var file = document.getElementById('fpFile');
  var btnOpen = form.querySelector('[data-fp="open"]');
  var btnShot = form.querySelector('[data-fp="shot"]');
  var btnStop = form.querySelector('[data-fp="stop"]');
  var saveBtn = document.getElementById('fpSave');
  var msg = document.getElementById('fpMsg');
  var stream = null;

  var MSG = <?= json_encode([
      'saving'   => $fpT['saving'],
      'save'     => $fpT['save'],
      'photoReq' => $fpT['photo_req'],
      'camErr'   => $fpT['cam_err'],
      'err'      => $fpT['err_save'],
      'saved'    => $fpT['saved'],
  ], JSON_UNESCAPED_UNICODE) ?>;
  var LANG = <?= json_encode($fpLang) ?>;
  var CSRF = form.querySelector('input[name="csrf"]').value;

  function showMsg(text, bad) {
    msg.textContent = text;
    msg.classList.toggle('bad', !!bad);
    msg.hidden = false;
    clearTimeout(showMsg._t);
    showMsg._t = setTimeout(function () { msg.hidden = true; }, 6000);
  }

  function setPhoto(dataUrl) {
    state.photo = dataUrl;
    preview.src = dataUrl;
    preview.hidden = false;
    empty.hidden = true;
  }

  function clearPhoto() {
    state.photo = '';
    preview.removeAttribute('src');
    preview.hidden = true;
    empty.hidden = false;
  }

  function stopCam() {
    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }
    video.srcObject = null;
    video.hidden = true;
    btnShot.hidden = true;
    btnStop.hidden = true;
    btnOpen.hidden = false;
    if (!state.photo) empty.hidden = false;
  }

  btnOpen.addEventListener('click', function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showMsg(MSG.camErr, true);
      return;
    }
    navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
      audio: false
    }).then(function (s) {
      stream = s;
      video.srcObject = s;
      video.hidden = false;
      preview.hidden = true;
      empty.hidden = true;
      var p = video.play();
      if (p && p.catch) p.catch(function () {});
      btnShot.hidden = false;
      btnStop.hidden = false;
      btnOpen.hidden = true;
    }).catch(function () {
      showMsg(MSG.camErr, true);
    });
  });

  btnShot.addEventListener('click', function () {
    var w = video.videoWidth || 720;
    var h = video.videoHeight || 960;
    var scale = Math.min(1, 1000 / w, 1400 / h);
    canvas.width = Math.round(w * scale);
    canvas.height = Math.round(h * scale);
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    setPhoto(canvas.toDataURL('image/jpeg', 0.86));
    stopCam();
  });

  btnStop.addEventListener('click', function () {
    stopCam();
    if (!state.photo) empty.hidden = false;
  });

  function shrink(dataUrl) {
    return new Promise(function (resolve) {
      var img = new Image();
      img.onload = function () {
        var scale = Math.min(1, 1000 / img.width, 1400 / img.height);
        if (scale >= 1) { resolve(dataUrl); return; }
        var c = document.createElement('canvas');
        c.width = Math.round(img.width * scale);
        c.height = Math.round(img.height * scale);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        resolve(c.toDataURL('image/jpeg', 0.86));
      };
      img.onerror = function () { resolve(dataUrl); };
      img.src = dataUrl;
    });
  }

  file.addEventListener('change', function () {
    var f = file.files && file.files[0];
    if (!f) return;
    if (!/^image\//.test(f.type)) { showMsg(MSG.err, true); return; }
    var reader = new FileReader();
    reader.onload = function () {
      shrink(String(reader.result)).then(function (data) {
        setPhoto(data);
        stopCam();
      });
    };
    reader.readAsDataURL(f);
  });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    if (!state.photo) {
      showMsg(MSG.photoReq, true);
      return;
    }
    var payload = {
      action: 'save',
      lang: LANG,
      csrf: CSRF,
      image: state.photo,
      weight: form.elements.weight.value,
      height: form.elements.height.value,
      age: form.elements.age.value,
      date: form.elements.date.value,
      note: form.elements.note.value
    };

    saveBtn.disabled = true;
    var old = saveBtn.textContent;
    saveBtn.textContent = MSG.saving;

    fetch('fitness-progress-api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.ok) throw new Error((j && j.message) || MSG.err);

      var grid = document.getElementById('fpGrid');
      var emptyNote = document.getElementById('fpEmpty');
      grid.insertAdjacentHTML('afterbegin', j.card);
      if (emptyNote) emptyNote.hidden = true;

      var stats = document.getElementById('fpStats');
      var months = document.getElementById('fpMonths');
      if (stats) stats.innerHTML = j.stats || '';
      if (months) months.innerHTML = j.months || '';

      form.elements.weight.value = '';
      form.elements.note.value = '';
      clearPhoto();
      stopCam();
      showMsg(MSG.saved, false);
    }).catch(function (e) {
      showMsg(e.message || MSG.err, true);
    }).then(function () {
      saveBtn.disabled = false;
      saveBtn.textContent = old;
    });
  });

  document.addEventListener('click', function (ev) {
    var monthBtn = ev.target.closest('.fp-month');
    if (monthBtn && document.getElementById('fpGrid')) {
      var month = monthBtn.getAttribute('data-month');
      document.querySelectorAll('#progress .fp-month').forEach(function (b) {
        b.classList.toggle('active', b === monthBtn);
      });
      document.querySelectorAll('#fpGrid .fp-card').forEach(function (card) {
        card.hidden = month !== 'all' && card.getAttribute('data-month') !== month;
      });
      return;
    }

    var del = ev.target.closest('.fp-del');
    if (del && document.getElementById('fpGrid')) {
      var confirmText = del.getAttribute('data-confirm') || '';
      if (confirmText && !window.confirm(confirmText)) return;
      del.disabled = true;
      fetch('fitness-progress-api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'delete', lang: LANG, csrf: CSRF, id: del.getAttribute('data-id') })
      }).then(function (r) { return r.json(); }).then(function (j) {
        if (!j || !j.ok) throw new Error((j && j.message) || MSG.err);
        var card = del.closest('.fp-card');
        if (card) card.remove();
        var stats = document.getElementById('fpStats');
        var months = document.getElementById('fpMonths');
        if (stats) stats.innerHTML = j.stats || '';
        if (months) months.innerHTML = j.months || '';
        if (!document.querySelectorAll('#fpGrid .fp-card').length) {
          var emptyNote = document.getElementById('fpEmpty');
          if (emptyNote) emptyNote.hidden = false;
        }
      }).catch(function (e) {
        del.disabled = false;
        showMsg(e.message || MSG.err, true);
      });
    }
  });
})();
</script>
<?php endif; ?>
