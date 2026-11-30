/*!
 * Polvor - Posts externos | Admin
 */
(function ($) {
  'use strict';

  var data = window.polvorData || {};

  function $id(id) {
    return document.getElementById(id);
  }

  function post(action, fields) {
    var body = new FormData();
    body.append('action', action);
    body.append('nonce', data.nonce);
    Object.keys(fields || {}).forEach(function (k) {
      body.append(k, fields[k]);
    });
    return fetch(data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (res) { return res.json(); })
      .then(function (res) {
        if (!res || !res.success) {
          throw new Error((res && res.data && res.data.message) || 'Algo deu errado. Tente de novo.');
        }
        return res.data;
      });
  }

  function badge(cls, label) {
    var span = document.createElement('span');
    span.className = 'polvor-badge ' + cls;
    span.textContent = label;
    return span;
  }

  function setStatus(el, cls, label, text) {
    if (!el) return;
    el.textContent = '';
    if (label) {
      el.appendChild(badge(cls, label));
      el.appendChild(document.createTextNode(' '));
    }
    el.appendChild(document.createTextNode(text || ''));
  }

  /* Copiar shortcode ----------------------------------------------------- */

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.polvor-copy__btn');
    if (!btn) return;
    e.preventDefault();

    var text = btn.getAttribute('data-copy');
    var done = function () {
      var old = btn.textContent;
      btn.textContent = 'Copiado!';
      btn.classList.add('is-copied');
      setTimeout(function () { btn.textContent = old; btn.classList.remove('is-copied'); }, 1600);
    };

    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done);
    } else {
      var input = btn.parentNode.querySelector('input');
      input.select();
      document.execCommand('copy');
      done();
    }
  });

  document.addEventListener('focusin', function (e) {
    if (e.target.matches('.polvor-copy input')) e.target.select();
  });

  /* Tela de edição ------------------------------------------------------- */

  var box = document.querySelector('.polvor-mb');
  if (!box) return;

  var postId = box.getAttribute('data-post-id');
  var domainInput = $id('polvor-domain');
  var typeSelect = $id('polvor-type');
  var catsInput = $id('polvor-categories');
  var catsBox = $id('polvor-cats');
  var accentInput = $id('polvor-accent');

  // Sliders de colunas mostram o valor.
  box.querySelectorAll('input[type="range"][data-output]').forEach(function (range) {
    var out = $id(range.getAttribute('data-output'));
    range.addEventListener('input', function () { out.textContent = range.value; });
  });

  // Testar conexão
  var testBtn = $id('polvor-test');
  var connection = $id('polvor-connection');

  function testConnection() {
    var value = domainInput.value.trim();
    if (!value) {
      domainInput.focus();
      return Promise.resolve();
    }

    testBtn.disabled = true;
    testBtn.textContent = 'Testando…';
    setStatus(connection, 'is-stale', 'Conectando', '');

    return post('polvor_test_connection', { domain: value })
      .then(function (res) {
        domainInput.value = res.domain;
        var current = typeSelect.value;
        typeSelect.innerHTML = '';
        Object.keys(res.types).forEach(function (base) {
          var opt = document.createElement('option');
          opt.value = base;
          opt.textContent = res.types[base];
          typeSelect.appendChild(opt);
        });
        typeSelect.value = res.types[current] ? current : (res.types.posts ? 'posts' : typeSelect.options[0].value);
        setStatus(connection, 'is-ok', 'Conectado', res.host + ' · ' + Object.keys(res.types).length + ' tipos de conteúdo encontrados');
        schedulePreview(0);
      })
      .catch(function (err) {
        setStatus(connection, 'is-error', 'Falhou', err.message);
      })
      .finally(function () {
        testBtn.disabled = false;
        testBtn.textContent = 'Testar conexão';
      });
  }

  testBtn.addEventListener('click', testConnection);
  domainInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); testConnection(); }
  });

  // Categorias
  var catsBtn = $id('polvor-load-cats');

  function selectedSlugs() {
    return catsInput.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
  }

  function syncChips() {
    var chosen = selectedSlugs();
    catsBox.querySelectorAll('button').forEach(function (chip) {
      var on = chosen.indexOf(chip.getAttribute('data-slug')) !== -1 || chosen.indexOf(chip.getAttribute('data-id')) !== -1;
      chip.classList.toggle('is-on', on);
      chip.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  catsBtn.addEventListener('click', function () {
    if (!catsBox.hidden) {
      catsBox.hidden = true;
      return;
    }
    catsBtn.disabled = true;
    catsBtn.textContent = 'Carregando…';

    post('polvor_categories', { domain: domainInput.value })
      .then(function (res) {
        catsBox.innerHTML = '';
        if (!res.categories.length) {
          catsBox.textContent = 'Nenhuma categoria encontrada.';
        }
        res.categories.forEach(function (cat) {
          var chip = document.createElement('button');
          chip.type = 'button';
          chip.className = 'polvor-chip';
          chip.setAttribute('data-slug', cat.slug);
          chip.setAttribute('data-id', String(cat.id));
          chip.textContent = cat.name + ' ';
          var count = document.createElement('small');
          count.textContent = cat.count;
          chip.appendChild(count);
          catsBox.appendChild(chip);
        });
        catsBox.hidden = false;
        syncChips();
      })
      .catch(function (err) { window.alert(err.message); })
      .finally(function () {
        catsBtn.disabled = false;
        catsBtn.textContent = 'Escolher da lista';
      });
  });

  catsBox.addEventListener('click', function (e) {
    var chip = e.target.closest('.polvor-chip');
    if (!chip) return;
    var slug = chip.getAttribute('data-slug');
    var id = chip.getAttribute('data-id');
    var list = selectedSlugs().filter(function (s) { return s !== slug && s !== id; });
    if (!chip.classList.contains('is-on')) list.push(slug);
    catsInput.value = list.join(',');
    syncChips();
    schedulePreview();
  });

  catsInput.addEventListener('input', syncChips);

  function toggleCategories() {
    $id('polvor-categories-field').classList.toggle('is-disabled', typeSelect.value !== 'posts');
  }
  typeSelect.addEventListener('change', toggleCategories);
  toggleCategories();

  // Template, disposição e cor
  function currentTemplate() {
    return box.querySelector('input[name="_polvor[theme]"]:checked');
  }

  function syncLayout() {
    var tpl = currentTemplate();
    var magazine = tpl && tpl.closest('.polvor-tpl').getAttribute('data-layout') === 'magazine';
    var slider = box.querySelector('input[name="_polvor[style]"]:checked');
    box.classList.toggle('is-magazine', !!magazine);
    box.classList.toggle('is-slider', !!(slider && slider.value === 'slider'));

    if (tpl && $.fn.wpColorPicker && accentInput) {
      $(accentInput).wpColorPicker('defaultColor', tpl.getAttribute('data-accent'));
    }
  }

  box.addEventListener('change', function (e) {
    if (e.target.name === '_polvor[theme]' || e.target.name === '_polvor[style]') syncLayout();
  });

  if ($.fn.wpColorPicker && accentInput) {
    $(accentInput).wpColorPicker({
      change: function () { schedulePreview(); },
      clear: function () { schedulePreview(); }
    });
  }
  syncLayout();

  /* Pré-visualização ----------------------------------------------------- */

  var previewBtn = $id('polvor-preview-btn');
  var frame = $id('polvor-preview-frame');
  var stage = $id('polvor-preview-stage');
  var empty = $id('polvor-preview-empty');
  var previewStatus = $id('polvor-preview-status');
  var form = $id('post');
  var timer = null;
  var running = 0;

  function collect() {
    var fields = {};
    new FormData(form).forEach(function (value, key) {
      if (key.indexOf('_polvor[') === 0) fields[key] = value;
    });
    fields.post_id = postId;
    return fields;
  }

  function renderPreview() {
    if (!domainInput.value.trim()) {
      setStatus(previewStatus, 'is-empty', '', 'Informe o site primeiro.');
      return;
    }

    var ticket = ++running;
    previewBtn.disabled = true;
    stage.classList.add('is-loading');
    setStatus(previewStatus, 'is-stale', 'Carregando', '');

    post('polvor_preview', collect())
      .then(function (res) {
        if (ticket !== running) return;
        frame.hidden = false;
        empty.hidden = true;
        frame.srcdoc = res.html;
        setStatus(previewStatus, 'is-ok', 'Pronto', res.count + (res.count === 1 ? ' post' : ' posts'));
      })
      .catch(function (err) {
        if (ticket !== running) return;
        setStatus(previewStatus, 'is-error', 'Erro', err.message);
      })
      .finally(function () {
        if (ticket !== running) return;
        previewBtn.disabled = false;
        stage.classList.remove('is-loading');
      });
  }

  function schedulePreview(wait) {
    if (frame.hidden && wait !== 0) return; // Só atualiza sozinho depois da primeira vez.
    clearTimeout(timer);
    timer = setTimeout(renderPreview, typeof wait === 'number' ? wait : 700);
  }

  previewBtn.addEventListener('click', function () { renderPreview(); });

  box.addEventListener('change', function (e) {
    if (e.target.name && e.target.name.indexOf('_polvor[') === 0 && e.target !== domainInput) schedulePreview();
  });
  box.addEventListener('input', function (e) {
    if (e.target.type === 'range' || e.target.type === 'number') schedulePreview();
  });

  // Altura do iframe acompanha o conteúdo.
  window.addEventListener('message', function (e) {
    if (e.source !== frame.contentWindow || !e.data || typeof e.data.polvorPreviewHeight !== 'number') return;
    frame.style.height = Math.min(Math.max(e.data.polvorPreviewHeight, 200), 4000) + 'px';
  });

  box.querySelectorAll('input[name="polvor_device"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      stage.classList.toggle('is-mobile', radio.value === 'mobile' && radio.checked);
    });
  });

  // Não deixa o formulário do post ser enviado pelos campos de dispositivo.
  form.addEventListener('submit', function () {
    box.querySelectorAll('input[name="polvor_device"]').forEach(function (r) { r.disabled = true; });
  });

  if (domainInput.value.trim()) {
    renderPreview();
  }
})(jQuery);
