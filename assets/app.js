// Small enhancements. Every page still works without JavaScript.
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const egp = n => Number(n).toLocaleString('en-US') + ' EGP';

// mobile menu
const toggle = $('.nav-toggle');
toggle?.addEventListener('click', () => {
  const open = toggle.getAttribute('aria-expanded') !== 'true';
  toggle.setAttribute('aria-expanded', open);
  document.body.classList.toggle('nav-open', open);
});

// hero plane: freeze it mid-flight for people who prefer less motion
if (reduced) $$('.hero-scene').forEach(svg => { svg.pauseAnimations(); svg.setCurrentTime(9); });

// swap From / To
$('[data-swap]')?.addEventListener('click', e => {
  const form = e.currentTarget.form;
  [form.from.value, form.to.value] = [form.to.value, form.from.value];
});

// departures board: letters flip through before landing on the real text
if (!reduced) {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
  const flip = el => {
    const target = el.dataset.flap;
    let frame = 0;
    const timer = setInterval(() => {
      el.textContent = [...target].map((c, i) =>
        c === ' ' || c === ':' || frame > i * 2 + 6 ? c : chars[Math.floor(Math.random() * chars.length)]
      ).join('');
      if (++frame > target.length * 2 + 6) { el.textContent = target; clearInterval(timer); }
    }, 45);
  };
  const io = new IntersectionObserver(entries => entries.forEach(en => {
    if (!en.isIntersecting) return;
    $$('.flap', en.target).forEach((el, i) => setTimeout(() => flip(el), i * 70));
    io.unobserve(en.target);
  }), { threshold: 0.3 });
  $$('.board').forEach(b => io.observe(b));
}

// seat picker summary
const seatForm = $('[data-seat-form]');
if (seatForm) {
  const update = () => {
    const pick = $('input[name=seat]:checked', seatForm);
    $('[data-seat-out]').textContent = pick ? pick.value : 'Not chosen';
    $('[data-class-out]').textContent = pick ? (pick.closest('.biz') ? 'Business' : 'Economy') : '–';
    $('[data-total-out]').textContent = egp(pick ? pick.dataset.price : 0);
  };
  seatForm.addEventListener('change', update);
  update();
}

// tabs on My trips (arrow keys move between them)
$$('[role=tablist]').forEach(list => {
  const tabs = $$('[role=tab]', list);
  const select = tab => tabs.forEach(t => {
    const on = t === tab;
    t.setAttribute('aria-selected', on);
    t.tabIndex = on ? 0 : -1;
    document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
    if (on) t.focus();
  });
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => select(t));
    t.addEventListener('keydown', e => {
      if (e.key === 'ArrowRight') select(tabs[(i + 1) % tabs.length]);
      if (e.key === 'ArrowLeft') select(tabs[(i - 1 + tabs.length) % tabs.length]);
    });
  });
});

// confirm before cancelling anything
$$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
  if (!confirm(f.dataset.confirm)) e.preventDefault();
}));

// admin "Add flight" dialog
$$('[data-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.open).showModal()));
$$('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));

// payment fields: group card digits, auto-insert the slash in MM/YY
$('[data-card]')?.addEventListener('input', e => {
  e.target.value = e.target.value.replace(/\D/g, '').slice(0, 19).replace(/(\d{4})(?=\d)/g, '$1 ');
});
$('[data-expiry]')?.addEventListener('input', e => {
  const d = e.target.value.replace(/\D/g, '').slice(0, 4);
  e.target.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
});
