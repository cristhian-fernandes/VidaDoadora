/* como-doar.js — comportamento da página "Como doar". Sem dependências. */
(function () {
  'use strict';
  var reduz = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var temIO = 'IntersectionObserver' in window;

  /* 1. Entrada suave das seções ao rolar */
  var reveladas = document.querySelectorAll('.revelar');
  if (temIO) {
    var obsRevelar = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('visivel'); obsRevelar.unobserve(e.target); }
      });
    }, { threshold: 0.1 });
    reveladas.forEach(function (el) { obsRevelar.observe(el); });
  } else {
    reveladas.forEach(function (el) { el.classList.add('visivel'); });
  }

  /* 2. Menu da página: destaca a seção visível */
  var links = Array.prototype.slice.call(document.querySelectorAll('.cd-subnav a'));
  var alvos = links.map(function (a) { return document.querySelector(a.getAttribute('href')); });
  if (temIO) {
    var obsMenu = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (e) {
        if (!e.isIntersecting) return;
        var idx = alvos.indexOf(e.target);
        links.forEach(function (l, k) {
          if (k === idx) l.setAttribute('aria-current', 'true'); else l.removeAttribute('aria-current');
        });
      });
    }, { rootMargin: '-35% 0px -60% 0px' });
    alvos.forEach(function (a) { if (a) obsMenu.observe(a); });
  }

  /* 3. Cartões que viram */
  var cartoes = Array.prototype.slice.call(document.querySelectorAll('.cd-flip'));
  cartoes.forEach(function (b) {
    b.addEventListener('click', function () {
      b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
      atualizarVirarTodos();
    });
  });
  var btnTodos = document.querySelector('[data-virar-todos]');
  function todosVirados() {
    return cartoes.every(function (c) { return c.getAttribute('aria-pressed') === 'true'; });
  }
  function atualizarVirarTodos() {
    if (btnTodos) btnTodos.textContent = todosVirados() ? 'Desvirar todos' : 'Virar todos';
  }
  if (btnTodos) {
    btnTodos.addEventListener('click', function () {
      var virar = !todosVirados();
      cartoes.forEach(function (c) { c.setAttribute('aria-pressed', virar ? 'true' : 'false'); });
      atualizarVirarTodos();
    });
  }

  /* 4. Intervalo entre doações + data da próxima */
  var caixa = document.querySelector('[data-intervalo]');
  if (caixa) {
    var botoes = caixa.querySelectorAll('.cd-seg button');
    var diasOut = caixa.querySelector('[data-dias-out]');
    var maxOut = caixa.querySelector('[data-max-out]');
    var gotas = caixa.querySelectorAll('.cd-gotas svg');
    var entrada = caixa.querySelector('[data-ultima]');
    var resultado = caixa.querySelector('[data-resultado]');
    var dias = 60, max = 4;

    var animar = function (de, para) {
      if (reduz) { diasOut.textContent = para; return; }
      var ini = performance.now();
      (function passo(t) {
        var p = Math.min((t - ini) / 450, 1);
        diasOut.textContent = Math.round(de + (para - de) * p);
        if (p < 1) requestAnimationFrame(passo);
      })(ini);
    };

    var mostrar = function (texto, classe) {
      resultado.textContent = texto;
      resultado.className = 'cd-resultado' + (classe ? ' ' + classe : '');
    };

    var calcular = function () {
      if (!entrada.value) { mostrar('Informe a data para ver quando você poderá doar novamente.'); return; }
      var p = entrada.value.split('-').map(Number);
      var ultima = new Date(p[0], p[1] - 1, p[2], 12);
      var hoje = new Date(); hoje.setHours(12, 0, 0, 0);
      if (ultima > hoje) { mostrar('Essa data está no futuro. Confira se digitou corretamente.', 'alerta'); return; }
      var prox = new Date(ultima); prox.setDate(prox.getDate() + dias);
      var falta = Math.round((prox - hoje) / 86400000);
      if (falta <= 0) {
        mostrar('Você já cumpriu o intervalo mínimo de ' + dias + ' dias. Lembre-se do limite de ' + max + ' doações em 12 meses.', 'ok');
      } else {
        var data = prox.toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' });
        mostrar('Você poderá doar novamente a partir de ' + data + ' (faltam ' + falta + (falta === 1 ? ' dia' : ' dias') + ').', 'alerta');
      }
    };

    botoes.forEach(function (b) {
      b.addEventListener('click', function () {
        botoes.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
        var novoDias = Number(b.dataset.dias);
        max = Number(b.dataset.max);
        animar(dias, novoDias);
        dias = novoDias;
        maxOut.textContent = max;
        gotas.forEach(function (g, k) { g.classList.toggle('off', k >= max); });
        calcular();
      });
    });
    entrada.addEventListener('input', calcular);
  }

  /* 5. Checklist com barra de progresso */
  var lista = document.querySelector('[data-checklist]');
  if (lista) {
    var caixas = lista.querySelectorAll('input[type=checkbox]');
    var barra = lista.querySelector('.cd-prog');
    var preench = barra.querySelector('span');
    var contagem = lista.querySelector('[data-contagem]');
    var mensagem = lista.querySelector('[data-mensagem]');
    var atualizar = function () {
      var n = 0;
      caixas.forEach(function (c) {
        if (c.checked) n++;
        c.parentNode.classList.toggle('on', c.checked);
      });
      var r = n / caixas.length;
      preench.style.width = (r * 100) + '%';
      barra.setAttribute('aria-valuenow', n);
      contagem.textContent = n + ' de ' + caixas.length;
      lista.classList.toggle('completo', n === caixas.length);
      mensagem.textContent =
        n === 0 ? 'Marque o que já está em ordem.' :
        r < 0.5 ? 'Bom começo! Continue conferindo.' :
        r < 1 ? 'Quase lá, falta pouco.' :
        'Tudo pronto! A avaliação final é feita pela equipe do hemocentro, no local.';
    };
    caixas.forEach(function (c) { c.addEventListener('change', atualizar); });
  }

  /* 6. Passo a passo da plataforma */
  var passos = document.querySelector('[data-passos]');
  if (passos) {
    var abas = Array.prototype.slice.call(passos.querySelectorAll('[role=tab]'));
    var paineis = Array.prototype.slice.call(passos.querySelectorAll('[role=tabpanel]'));
    var ant = passos.querySelector('[data-ant]');
    var prox = passos.querySelector('[data-prox]');
    var atual = 0;
    var ir = function (n, foco) {
      atual = Math.max(0, Math.min(n, abas.length - 1));
      abas.forEach(function (a, k) {
        a.setAttribute('aria-selected', k === atual ? 'true' : 'false');
        a.tabIndex = k === atual ? 0 : -1;
        a.classList.toggle('feito', k < atual);
      });
      paineis.forEach(function (p, k) { p.hidden = k !== atual; });
      passos.style.setProperty('--p', atual / (abas.length - 1));
      ant.disabled = atual === 0;
      prox.disabled = atual === abas.length - 1;
      if (foco) abas[atual].focus();
    };
    abas.forEach(function (a, k) {
      a.addEventListener('click', function () { ir(k); });
      a.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight') { e.preventDefault(); ir(atual + 1, true); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); ir(atual - 1, true); }
      });
    });
    ant.addEventListener('click', function () { ir(atual - 1); });
    prox.addEventListener('click', function () { ir(atual + 1); });
    ir(0);
  }
})();