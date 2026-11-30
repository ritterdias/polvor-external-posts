/*!
 * Polvor - Posts externos | Carrossel
 * Rolagem nativa com scroll-snap. Este script só adiciona setas e autoplay.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var ICON = {
    prev: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>',
    next: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>'
  };

  function makeButton(dir, label) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'polvor__nav polvor__nav--' + dir;
    btn.setAttribute('aria-label', label);
    btn.innerHTML = ICON[dir];
    return btn;
  }

  function init(track) {
    if (track.getAttribute('data-polvor-ready')) return;
    track.setAttribute('data-polvor-ready', '1');

    var wrap = track.parentNode;
    var prev = makeButton('prev', 'Posts anteriores');
    var next = makeButton('next', 'Próximos posts');
    var behavior = reduceMotion ? 'auto' : 'smooth';
    var delay = parseInt(track.getAttribute('data-autoplay'), 10) || 0;
    var timer = null;
    var paused = false;

    wrap.appendChild(prev);
    wrap.appendChild(next);

    function slideWidth() {
      var first = track.firstElementChild;
      return first ? first.getBoundingClientRect().width : track.clientWidth;
    }

    function atStart() {
      return track.scrollLeft <= 2;
    }

    function atEnd() {
      return track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
    }

    function go(dir, loop) {
      if (dir > 0 && atEnd()) {
        if (loop) track.scrollTo({ left: 0, behavior: behavior });
        return;
      }
      if (dir < 0 && atStart()) {
        if (loop) track.scrollTo({ left: track.scrollWidth, behavior: behavior });
        return;
      }
      track.scrollBy({ left: dir * slideWidth(), behavior: behavior });
    }

    function update() {
      wrap.classList.toggle('is-scrollable', track.scrollWidth > track.clientWidth + 2);
      prev.disabled = atStart();
      next.disabled = atEnd();
    }

    function stop() {
      if (timer) window.clearInterval(timer);
      timer = null;
    }

    function start() {
      stop();
      if (!delay || reduceMotion || paused) return;
      timer = window.setInterval(function () {
        if (!document.hidden) go(1, true);
      }, delay);
    }

    prev.addEventListener('click', function () { go(-1, false); });
    next.addEventListener('click', function () { go(1, false); });

    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1, false); }
      if (e.key === 'ArrowRight') { e.preventDefault(); go(1, false); }
    });

    var scrollTick = null;
    track.addEventListener('scroll', function () {
      if (scrollTick) return;
      scrollTick = window.requestAnimationFrame(function () {
        scrollTick = null;
        update();
      });
    }, { passive: true });

    // Pausa enquanto a pessoa interage.
    wrap.addEventListener('mouseenter', function () { paused = true; stop(); });
    wrap.addEventListener('mouseleave', function () { paused = false; start(); });
    wrap.addEventListener('focusin', function () { paused = true; stop(); });
    wrap.addEventListener('focusout', function () { paused = false; start(); });
    track.addEventListener('touchstart', function () { paused = true; stop(); }, { passive: true });

    if ('ResizeObserver' in window) {
      new ResizeObserver(update).observe(track);
    } else {
      window.addEventListener('resize', update);
    }

    update();
    start();
  }

  function boot() {
    var tracks = document.querySelectorAll('.polvor__slider');
    for (var i = 0; i < tracks.length; i++) init(tracks[i]);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
