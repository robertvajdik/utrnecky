/* Admin → Fotogalerie: resize photos in the browser, then upload them one by one with progress.
   Big phone photos (5–15 MB) shrink to ~0.5 MB, so server upload limits (post_max_size,
   max_file_uploads) no longer matter. Without JS the plain form still works. */
(function () {
  'use strict';
  var form = document.getElementById('gal-upload');
  if (!form || !window.FormData || !window.XMLHttpRequest) return;

  var MAX_SIDE = 2000;      // server makes 1800 px + 640 px thumb from this
  var QUALITY = 0.88;
  var PARALLEL = 2;

  var input = form.querySelector('input[type=file]');
  var zone = form.querySelector('.dropzone');
  var list = form.querySelector('.up-list');
  var summary = form.querySelector('.up-summary');
  var button = form.querySelector('button');
  var queue = [];           // { file, li, state: 'ready'|'busy'|'done'|'error' }
  var busy = false;

  input.removeAttribute('required');

  function fmtSize(b) {
    return b > 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' kB';
  }

  function isImage(f) {
    return /^image\//.test(f.type) || /\.(jpe?g|png|webp|heic|heif)$/i.test(f.name);
  }

  function addFiles(files) {
    if (busy) return;
    Array.prototype.forEach.call(files, function (file) {
      if (!isImage(file)) return;
      var dup = queue.some(function (q) { return q.file.name === file.name && q.file.size === file.size && q.state !== 'done'; });
      if (dup) return;
      var li = document.createElement('li');
      li.className = 'up-item';
      li.innerHTML = '<span class="up-thumb"></span><span class="up-info"><span class="up-name"></span>' +
        '<span class="up-status muted"></span><span class="up-bar"><span></span></span></span>' +
        '<button type="button" class="up-remove" aria-label="Odebrat">×</button>';
      li.querySelector('.up-name').textContent = file.name;
      li.querySelector('.up-status').textContent = fmtSize(file.size);
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.alt = '';
      img.onload = function () { URL.revokeObjectURL(url); };
      img.onerror = function () { URL.revokeObjectURL(url); li.querySelector('.up-thumb').textContent = '🖼'; };
      img.src = url;
      li.querySelector('.up-thumb').appendChild(img);
      var item = { file: file, li: li, state: 'ready' };
      li.querySelector('.up-remove').addEventListener('click', function () {
        if (busy) return;
        queue.splice(queue.indexOf(item), 1);
        li.remove();
        refresh();
      });
      queue.push(item);
      list.appendChild(li);
    });
    input.value = '';
    refresh();
  }

  function pending() {
    return queue.filter(function (q) { return q.state === 'ready' || q.state === 'error'; });
  }

  function refresh() {
    var n = pending().length;
    list.hidden = queue.length === 0;
    button.disabled = busy || n === 0;
    button.textContent = busy ? 'Nahrávám…' : n ? 'Nahrát fotky (' + n + ')' : 'Nahrát fotky';
  }

  function setStatus(item, text, state) {
    item.li.querySelector('.up-status').textContent = text;
    if (state) { item.state = state; item.li.className = 'up-item is-' + state; }
  }

  function setProgress(item, frac) {
    item.li.querySelector('.up-bar > span').style.width = Math.round(frac * 100) + '%';
  }

  /* Downscale + fix EXIF rotation; returns a Blob, or the original file when it can't be decoded
     (e.g. HEIC in Chrome) or resizing wouldn't help. */
  function shrink(file) {
    if (!window.createImageBitmap || !document.createElement('canvas').toBlob) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).catch(function () {
      return createImageBitmap(file);
    }).then(function (bmp) {
      var scale = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
      var keepPng = file.type === 'image/png';
      if (scale === 1 && file.size < 2.5 * 1048576 && /^image\/(jpeg|png|webp)$/.test(file.type)) { bmp.close && bmp.close(); return file; }
      var c = document.createElement('canvas');
      c.width = Math.round(bmp.width * scale);
      c.height = Math.round(bmp.height * scale);
      var ctx = c.getContext('2d');
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(bmp, 0, 0, c.width, c.height);
      bmp.close && bmp.close();
      return new Promise(function (resolve) {
        c.toBlob(function (blob) { resolve(blob && blob.size < file.size ? blob : file); },
          keepPng ? 'image/png' : 'image/jpeg', QUALITY);
      });
    }).catch(function () { return file; });
  }

  function send(item, blob) {
    return new Promise(function (resolve) {
      var fd = new FormData();
      fd.append('csrf', form.elements.csrf.value);
      fd.append('action', 'upload');
      fd.append('caption_cs', form.elements.caption_cs.value);
      fd.append('caption_en', form.elements.caption_en.value);
      if (form.elements.event_id) fd.append('event_id', form.elements.event_id.value);
      var name = item.file.name;
      if (blob !== item.file) name = name.replace(/\.[^.]+$/, '') + (blob.type === 'image/png' ? '.png' : '.jpg');
      fd.append('photos[]', blob, name);

      var xhr = new XMLHttpRequest();
      xhr.open('POST', form.getAttribute('action') || location.pathname);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      xhr.upload.onprogress = function (e) { if (e.lengthComputable) setProgress(item, e.loaded / e.total); };
      xhr.onload = function () {
        var res = null;
        try { res = JSON.parse(xhr.responseText); } catch (e) { /* not JSON */ }
        if (res && res.ok) { setProgress(item, 1); setStatus(item, 'Nahráno ✓', 'done'); }
        else setStatus(item, (res && res.error) || 'Chyba serveru (' + xhr.status + ')', 'error');
        resolve();
      };
      xhr.onerror = function () { setStatus(item, 'Chyba připojení – zkuste to znovu', 'error'); resolve(); };
      xhr.send(fd);
    });
  }

  function worker(todo) {
    var item = todo.shift();
    if (!item) return Promise.resolve();
    setStatus(item, 'Zmenšuji…', 'busy');
    setProgress(item, 0);
    return shrink(item.file).then(function (blob) {
      setStatus(item, 'Nahrávám ' + fmtSize(blob.size) + '…');
      return send(item, blob);
    }).then(function () { return worker(todo); });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var todo = pending();
    if (busy || !todo.length) return;
    busy = true;
    summary.hidden = true;
    refresh();
    ensureEvent().then(function () {
      var workers = [];
      for (var i = 0; i < PARALLEL; i++) workers.push(worker(todo));
      return Promise.all(workers);
    }).then(function () {
      busy = false;
      var done = queue.filter(function (q) { return q.state === 'done'; }).length;
      var failed = queue.filter(function (q) { return q.state === 'error'; }).length;
      var target = location.pathname + (evSelect && evSelect.value ? '?event=' + evSelect.value : location.search);
      if (!failed) { location.href = target; return; }
      showSummary('Nahráno ' + done + ', nepovedlo se ' + failed + '. ', done ? target : null);
      refresh();
    }, function (msg) {
      busy = false;
      showSummary(msg, null);
      refresh();
    });
  });

  function showSummary(text, link) {
    summary.hidden = false;
    summary.innerHTML = '';
    summary.appendChild(document.createTextNode(text));
    if (link) {
      var a = document.createElement('a');
      a.href = link;
      a.textContent = 'Zobrazit nahrané fotky';
      summary.appendChild(a);
    }
  }

  /* "+ Nová akce": show the name/date fields; on upload create the event once, then use its id */
  var evSelect = document.getElementById('up-event');
  var newBox = document.getElementById('new-event');
  function toggleNew() {
    if (!evSelect || !newBox) return;
    var on = evSelect.value === 'new';
    newBox.hidden = !on;
    if (on) form.elements.new_title_cs.focus();
  }
  if (evSelect) { evSelect.addEventListener('change', toggleNew); newBox.hidden = evSelect.value !== 'new'; }

  function ensureEvent() {
    if (!evSelect || evSelect.value !== 'new') return Promise.resolve();
    return new Promise(function (resolve, reject) {
      var fd = new FormData();
      fd.append('csrf', form.elements.csrf.value);
      fd.append('action', 'create_event');
      fd.append('new_title_cs', form.elements.new_title_cs.value);
      fd.append('new_title_en', form.elements.new_title_en.value);
      fd.append('new_date', form.elements.new_date.value);
      var xhr = new XMLHttpRequest();
      xhr.open('POST', form.getAttribute('action') || location.pathname);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      xhr.onload = function () {
        var res = null;
        try { res = JSON.parse(xhr.responseText); } catch (e) { /* not JSON */ }
        if (!res || !res.ok) { reject((res && res.error) || 'Akci se nepodařilo vytvořit (' + xhr.status + ').'); return; }
        var opt = document.createElement('option');
        opt.value = String(res.id);
        opt.textContent = res.label;
        evSelect.insertBefore(opt, evSelect.options[1] || null);
        evSelect.value = opt.value;
        newBox.hidden = true;
        resolve();
      };
      xhr.onerror = function () { reject('Chyba připojení – zkuste to znovu.'); };
      xhr.send(fd);
    });
  }

  input.addEventListener('change', function () { addFiles(input.files); });

  ['dragenter', 'dragover'].forEach(function (t) {
    zone.addEventListener(t, function (e) { e.preventDefault(); zone.classList.add('is-over'); });
  });
  ['dragleave', 'drop'].forEach(function (t) {
    zone.addEventListener(t, function () { zone.classList.remove('is-over'); });
  });
  zone.addEventListener('drop', function (e) {
    e.preventDefault();
    if (e.dataTransfer && e.dataTransfer.files) addFiles(e.dataTransfer.files);
  });
  // dropping next to the zone must not navigate away to the image
  window.addEventListener('dragover', function (e) { e.preventDefault(); });
  window.addEventListener('drop', function (e) { e.preventDefault(); });

  // paste screenshots / copied images
  document.addEventListener('paste', function (e) {
    var files = e.clipboardData && e.clipboardData.files;
    if (files && files.length) addFiles(files);
  });

  refresh();
})();
