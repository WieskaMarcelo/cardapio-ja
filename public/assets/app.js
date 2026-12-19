(() => {
  const form = document.getElementById('form');
  const ok = document.getElementById('sucesso');
  const geral = document.getElementById('erro-geral');
  const UFS = 'AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'.split(' ');

  // Máscara do WhatsApp: (00) 00000-0000
  form.whatsapp.addEventListener('input', (e) => {
    const d = e.target.value.replace(/\D/g, '').slice(0, 11);
    let v = d;
    if (d.length > 10) v = `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    else if (d.length > 6) v = `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    else if (d.length > 2) v = `(${d.slice(0, 2)}) ${d.slice(2)}`;
    else if (d.length) v = `(${d}`;
    e.target.value = v;
  });

  // Botões dos planos já escolhem o plano no formulário
  document.querySelectorAll('[data-plano]').forEach((a) =>
    a.addEventListener('click', () => { form.plano.value = a.dataset.plano; }));

  const setErro = (campo, msg) => {
    const el = form.querySelector(`[data-erro="${campo}"]`);
    if (el) el.textContent = msg || '';
    const inp = form.elements[campo];
    if (inp) inp.setAttribute('aria-invalid', msg ? 'true' : 'false');
  };

  // Mesmas regras do servidor (o servidor é quem manda; isto é só conforto)
  function validar() {
    const e = {};
    const v = (n) => form[n].value.trim();
    if (v('restaurante').length < 2) e.restaurante = 'Informe o nome do restaurante.';
    if (v('responsavel').length < 2) e.responsavel = 'Informe o nome do responsável.';
    const z = v('whatsapp').replace(/\D/g, '');
    const ddd = +z.slice(0, 2);
    if (![10, 11].includes(z.length) || ddd < 11 || (z.length === 11 && z[2] !== '9'))
      e.whatsapp = 'WhatsApp inválido. Use DDD + número, ex.: (75) 99999-0000.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('email'))) e.email = 'Informe um e-mail válido.';
    const m = v('cidade_uf').match(/^(.{2,80})\s*\/\s*([A-Za-z]{2})$/);
    if (!m || !UFS.includes(m[2].toUpperCase())) e.cidade_uf = 'Use o formato Cidade/UF, ex.: Salvador/BA.';
    if (!form.plano.value) e.plano = 'Escolha o plano de interesse.';
    return e;
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    ok.hidden = true; geral.hidden = true;
    ['restaurante', 'responsavel', 'whatsapp', 'email', 'cidade_uf', 'cozinha', 'plano'].forEach((c) => setErro(c, ''));

    const erros = validar();
    if (Object.keys(erros).length) {
      Object.entries(erros).forEach(([c, m]) => setErro(c, m));
      form.elements[Object.keys(erros)[0]].focus();
      return;
    }

    const btn = form.querySelector('button[type=submit]');
    btn.disabled = true;
    try {
      const r = await fetch(form.action, { method: 'POST', body: new FormData(form) });
      const j = await r.json().catch(() => ({}));
      if (r.ok && j.ok) {
        form.reset();
        form.hidden = true;
        ok.hidden = false;
        ok.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } else if (j.erros) {
        Object.entries(j.erros).forEach(([c, m]) => setErro(c, m));
        form.elements[Object.keys(j.erros)[0]]?.focus();
      } else {
        geral.textContent = j.erro || 'Algo deu errado. Tente novamente.';
        geral.hidden = false;
      }
    } catch {
      geral.textContent = 'Sem conexão. Verifique a internet e tente de novo.';
      geral.hidden = false;
    } finally {
      btn.disabled = false;
    }
  });
})();
