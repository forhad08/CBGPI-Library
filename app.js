(() => {
  document.addEventListener('click', e => {
    const t = e.target.closest('button, a');
    const side = document.getElementById('side');
    if (side && side.classList.contains('open') && !e.target.closest('#side, [data-menu]')) side.classList.remove('open');
    if (!t) return;
    if (t.hasAttribute('data-close')) t.parentElement.remove();
    if (t.hasAttribute('data-print')) window.print();
    if (t.hasAttribute('data-menu')) side.classList.toggle('open');
    if (t.hasAttribute('data-reveal')) {
      const i = t.previousElementSibling, show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      t.textContent = show ? 'লুকান' : 'দেখুন';
    }
    if (t.dataset.confirm && !confirm(t.dataset.confirm)) e.preventDefault();
  });

  // সিলেক্ট বা টিক বদলালেই ফিল্টার কাজ করে
  document.querySelectorAll('form[data-autosubmit]').forEach(f =>
    f.addEventListener('change', e => { if (e.target.matches('select, [type=checkbox]')) f.requestSubmit(); }));

  // ডাবল ক্লিকে দুবার জমা হওয়া ঠেকানো
  document.querySelectorAll('form[method=post]').forEach(f => f.addEventListener('submit', e => {
    if (f.dataset.sent) { e.preventDefault(); return; }
    f.dataset.sent = '1';
    setTimeout(() => delete f.dataset.sent, 3000);
  }));

  // "/" চাপলে সার্চ বক্সে যায়, Esc চাপলে মেনু বন্ধ
  document.addEventListener('keydown', e => {
    const s = document.querySelector('[data-slash], #hs');
    if (e.key === '/' && s && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); s.focus(); }
    if (e.key === 'Escape') document.getElementById('side')?.classList.remove('open');
  });

  document.querySelectorAll('[data-lookup]').forEach((box, n) => {
    const input = box.querySelector('input'), list = document.createElement('ul');
    list.id = 'sg' + n; list.setAttribute('role', 'listbox'); list.hidden = true; box.append(list);
    input.setAttribute('role', 'combobox'); input.setAttribute('aria-controls', list.id); input.setAttribute('aria-expanded', 'false');
    let timer, active = -1, seq = 0;
    const close = () => { list.hidden = true; active = -1; input.setAttribute('aria-expanded', 'false'); };
    const pick = li => { input.value = li.dataset.value; close(); input.form.requestSubmit(); };
    input.addEventListener('input', () => {
      clearTimeout(timer); close();
      const mine = ++seq;
      timer = setTimeout(async () => {
        if (input.value.trim().length < 2) return;
        try {
          const res = await fetch('index.php?p=lookup&type=' + box.dataset.lookup + '&q=' + encodeURIComponent(input.value.trim()));
          const data = await res.json();
          if (mine !== seq || !data.length) return;
          list.replaceChildren(...data.map(d => {
            const li = document.createElement('li'), a = document.createElement('span'), b = document.createElement('small');
            li.setAttribute('role', 'option'); li.dataset.value = d.value; a.textContent = d.main; b.textContent = d.sub; li.append(a, b);
            li.addEventListener('mousedown', ev => { ev.preventDefault(); pick(li); });
            return li;
          }));
          list.hidden = false; input.setAttribute('aria-expanded', 'true');
        } catch (_) { /* সাজেশন না এলেও ফর্ম কাজ করে */ }
      }, 180);
    });
    input.addEventListener('keydown', e => {
      if (list.hidden) return;
      const items = [...list.children];
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        active = e.key === 'ArrowDown' ? (active + 1) % items.length : (active <= 0 ? items.length - 1 : active - 1);
        items.forEach((li, i) => li.setAttribute('aria-selected', i === active));
      } else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(items[active]); }
      else if (e.key === 'Escape') close();
    });
    input.addEventListener('blur', () => { seq++; close(); });
  });
})();
