// Progressive enhancements for the Django Girls Freetown portal.
document.addEventListener('DOMContentLoaded', function () {
  // Accessible left-side navigation drawer.
  var toggle = document.querySelector('[data-drawer-toggle]');
  var drawer = document.querySelector('[data-drawer]');
  var backdrop = document.querySelector('.drawer-backdrop');
  var closeControls = document.querySelectorAll('[data-drawer-close]');
  function setDrawer(open) {
    if (!toggle || !drawer || !backdrop) return;
    drawer.classList.toggle('open', open);
    backdrop.hidden = !open;
    requestAnimationFrame(function () { backdrop.classList.toggle('visible', open); });
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    document.body.classList.toggle('drawer-open', open);
    if (open) {
      var firstLink = drawer.querySelector('a');
      if (firstLink) firstLink.focus();
    } else {
      toggle.focus();
    }
  }
  if (toggle && drawer && backdrop) {
    toggle.addEventListener('click', function () { setDrawer(toggle.getAttribute('aria-expanded') !== 'true'); });
    closeControls.forEach(function (item) { item.addEventListener('click', function () { setDrawer(false); }); });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') setDrawer(false); });
  }


  // Reveal homepage sections as they enter the viewport (with reduced-motion support).
  var revealItems = document.querySelectorAll('.reveal-on-scroll');
  if (revealItems.length) {
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      var revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, {threshold: 0.12, rootMargin: '0px 0px -35px 0px'});
      revealItems.forEach(function (item) { revealObserver.observe(item); });
    } else {
      revealItems.forEach(function (item) { item.classList.add('is-visible'); });
    }
  }

  // Show / hide password.
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  // Password strength meter.
  var pw = document.getElementById('password');
  var meter = document.getElementById('strength');
  if (pw && meter) {
    var label = meter.querySelector('.strength-label');
    pw.addEventListener('input', function () {
      var v = pw.value, score = 0;
      if (v.length >= 8) score++;
      if (/[A-Za-z]/.test(v) && /[0-9]/.test(v)) score++;
      if (v.length >= 12) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      var names = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];
      meter.setAttribute('data-level', v ? score : 0);
      if (label) label.textContent = v ? names[score] : '';
    });
  }

  // Fade flash messages after a few seconds.
  var flash = document.querySelector('.flash');
  if (flash) window.setTimeout(function () { flash.classList.add('hide'); }, 6500);

  // Poll messages while a conversation is open (permission is rechecked server-side).
  var messageBox = document.querySelector('[data-message-poll]');
  if (messageBox) {
    var conversationId = messageBox.getAttribute('data-conversation');
    var lastId = parseInt(messageBox.getAttribute('data-last-id') || '0', 10);
    var endpoint = messageBox.getAttribute('data-endpoint');
    window.setInterval(function () {
      fetch(endpoint + '?conversation=' + encodeURIComponent(conversationId) + '&after=' + lastId, {credentials: 'same-origin'})
        .then(function (res) { if (!res.ok) throw new Error('Message refresh failed'); return res.json(); })
        .then(function (payload) {
          if (!payload || !Array.isArray(payload.messages) || !payload.messages.length) return;
          payload.messages.forEach(function (m) {
            if (m.id <= lastId) return;
            var article = document.createElement('article');
            article.className = 'chat-message' + (m.mine ? ' mine' : '');
            var body = document.createElement('p'); body.textContent = m.body;
            var meta = document.createElement('small'); meta.textContent = m.sender + ' · ' + m.time;
            article.appendChild(body); article.appendChild(meta); messageBox.appendChild(article);
            lastId = Math.max(lastId, m.id);
          });
          messageBox.setAttribute('data-last-id', String(lastId));
          messageBox.scrollTop = messageBox.scrollHeight;
        }).catch(function () { /* Keep the conversation usable during brief network failures. */ });
    }, 9000);
  }
});
