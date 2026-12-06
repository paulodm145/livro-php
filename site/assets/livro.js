// PHP Moderno do Zero: comportamento do site (tema, progresso, cópia de código,
// sumário lateral e animações dos diagramas de sequência). Sem dependências.
(() => {
  'use strict';
  const raiz = document.documentElement;

  // ---------------------------------------------------------------- tema
  document.querySelector('.tema')?.addEventListener('click', () => {
    raiz.dataset.tema = raiz.dataset.tema === 'escuro' ? 'claro' : 'escuro';
    localStorage.setItem('tema', raiz.dataset.tema);
  });

  // -------------------------------------------------- progresso da leitura
  const barra = document.querySelector('.progresso');
  const atualizarProgresso = () => {
    const total = raiz.scrollHeight - raiz.clientHeight;
    if (barra) barra.style.width = total > 0 ? `${(raiz.scrollTop / total) * 100}%` : '0';
  };
  addEventListener('scroll', atualizarProgresso, { passive: true });
  atualizarProgresso();

  // ----------------------------------------------------- copiar o código
  document.querySelectorAll('div.sourceCode, main pre:not(.sourceCode)').forEach((bloco) => {
    if (bloco.closest('.capa')) return;
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'copiar';
    botao.textContent = 'Copiar';
    botao.addEventListener('click', async () => {
      const texto = bloco.querySelector('code')?.innerText ?? bloco.innerText;
      try {
        await navigator.clipboard.writeText(texto);
        botao.textContent = 'Copiado!';
      } catch {
        botao.textContent = 'Não deu :(';
      }
      setTimeout(() => (botao.textContent = 'Copiar'), 1600);
    });
    bloco.append(botao);
  });

  // ---------------------------------------- seção atual no sumário lateral
  const links = [...document.querySelectorAll('.lateral a[href^="#"]')];
  if (links.length) {
    const alvos = links.map((a) => document.getElementById(decodeURIComponent(a.hash.slice(1)))).filter(Boolean);
    const marcar = () => {
      let atual = alvos[0];
      for (const alvo of alvos) if (alvo.getBoundingClientRect().top < 120) atual = alvo;
      links.forEach((a) => a.classList.toggle('ativo', atual && a.hash.slice(1) === atual.id));
    };
    addEventListener('scroll', marcar, { passive: true });
    marcar();
  }

  // ------------------------------------- animação dos diagramas de sequência
  const NS = 'http://www.w3.org/2000/svg';
  const reduzido = matchMedia('(prefers-reduced-motion: reduce)').matches;

  const el = (nome, atributos = {}, pai = null) => {
    const no = document.createElementNS(NS, nome);
    for (const [k, v] of Object.entries(atributos)) no.setAttribute(k, v);
    if (pai) pai.append(no);
    return no;
  };

  // Quebra um texto em linhas: respeita os <br/> e corta linhas longas
  const linhas = (texto, largura = 38) => texto.split(/<br\s*\/?>/i).flatMap((parte) => {
    const palavras = parte.trim().split(/\s+/);
    const saida = [];
    let linha = '';
    for (const p of palavras) {
      if ((linha + ' ' + p).trim().length > largura && linha) { saida.push(linha); linha = p; } else { linha = (linha + ' ' + p).trim(); }
    }
    if (linha) saida.push(linha);
    return saida;
  });

  const textoSimples = (texto) => texto.replace(/<br\s*\/?>/gi, ' ');

  const escrever = (pai, texto, x, y, classe, largura) => {
    const t = el('text', { x, y, class: classe }, pai);
    linhas(texto, largura).forEach((linha, i) => {
      const span = el('tspan', { x, dy: i === 0 ? 0 : 17 }, t);
      span.textContent = linha;
    });
    return t;
  };

  function montarSequencia(caixa) {
    const dados = JSON.parse(caixa.dataset.sequencia);
    const n = dados.participantes.length;
    const coluna = n > 5 ? 150 : n > 4 ? 170 : 210;
    const largura = Math.max(640, coluna * n);
    const x = (i) => largura / n * (i + 0.5);
    const topo = 74;
    const nLinhasDe = (p) => linhas(p.texto, p.tipo === 'nota' ? 34 : 30).length;
    const alturas = dados.passos.map((p) => 30 + 17 * (nLinhasDe(p) - 1) + (p.tipo === 'nota' ? 10 : 0) + (p.bloco ? 16 : 0));
    const ys = [];
    let y = topo + 30;
    alturas.forEach((h) => { ys.push(y + h - 14); y += h + 12; });
    const altura = y + 10;

    caixa.innerHTML = '<div class="palco"></div><p class="legenda" aria-live="polite"></p><div class="controles">'
      + '<button type="button" data-acao="inicio" title="Voltar ao início" aria-label="Voltar ao início">⏮</button>'
      + '<button type="button" data-acao="anterior" title="Passo anterior" aria-label="Passo anterior">◀</button>'
      + '<button type="button" data-acao="play" class="play" title="Reproduzir" aria-label="Reproduzir">▶</button>'
      + '<button type="button" data-acao="proximo" title="Próximo passo" aria-label="Próximo passo">▶|</button>'
      + '<span class="contador"></span></div>';

    const svg = el('svg', { viewBox: `0 0 ${largura} ${altura}`, style: `width: 100%; max-width: ${largura}px`, role: 'img', 'aria-label': 'Diagrama de sequência animado' });
    caixa.querySelector('.palco').append(svg);

    // Participantes e linhas de vida
    dados.participantes.forEach((p, i) => {
      el('line', { x1: x(i), y1: topo, x2: x(i), y2: altura - 6, class: 'seq-vida' }, svg);
      el('rect', { x: x(i) - coluna / 2 + 10, y: 8, width: coluna - 20, height: topo - 16, rx: 10, class: 'seq-caixa' }, svg);
      const nomes = linhas((p.ator ? '👤 ' : '') + p.nome, 20);
      escrever(svg, nomes.join('<br/>'), x(i), topo / 2 + 5 - (nomes.length - 1) * 8.5, 'seq-nome', 24);
    });

    // Passos
    const grupos = dados.passos.map((passo, i) => {
      const g = el('g', { class: 'seq-passo' + (passo.tipo === 'nota' ? ' seq-nota' : '') + (passo.volta ? ' seq-volta' : '') }, svg);
      const yLinha = ys[i];
      const nLinhas = linhas(passo.texto, passo.tipo === 'nota' ? 34 : 30).length;
      if (passo.bloco) escrever(g, `[${passo.bloco}]`, (x(passo.de) + x(passo.para)) / 2 || x(passo.de), yLinha - 17 * nLinhas - 14, 'seq-bloco', 60);

      if (passo.tipo === 'nota') {
        const x1 = Math.max(6, Math.min(x(passo.de), x(passo.para)) - (passo.de === passo.para ? 120 : coluna / 2 - 14));
        const x2 = Math.min(largura - 6, Math.max(x(passo.de), x(passo.para)) + (passo.de === passo.para ? 120 : coluna / 2 - 14));
        const h = 14 + 17 * nLinhas;
        el('rect', { x: x1, y: yLinha - h + 6, width: x2 - x1, height: h, rx: 8 }, g);
        escrever(g, passo.texto, (x1 + x2) / 2, yLinha - h + 24, 'seq-texto', 34);
        return { g, passo };
      }

      const xa = x(passo.de), xb = x(passo.para);
      let caminho;
      if (passo.de === passo.para) {
        caminho = `M ${xa} ${yLinha - 10} h 44 v 20 h -40`;
        el('path', { d: `M ${xa + 4} ${yLinha + 10} l 9 -5 v 10 z`, class: 'seq-ponta' }, g);
        escrever(g, passo.texto, xa + 50 + 70, yLinha - 6 - 17 * (nLinhas - 1), 'seq-texto', 30);
      } else {
        const dir = xb > xa ? 1 : -1;
        caminho = `M ${xa} ${yLinha} L ${xb - dir * 10} ${yLinha}`;
        el('path', { d: `M ${xb} ${yLinha} l ${-dir * 12} -6 v 12 z`, class: 'seq-ponta' }, g);
        escrever(g, passo.texto, (xa + xb) / 2, yLinha - 10 - 17 * (nLinhas - 1), 'seq-texto', 30);
      }
      const linha = el('path', { d: caminho, class: 'seq-linha' }, g);
      return { g, passo, linha };
    });

    const pacote = el('circle', { r: 6, class: 'seq-pacote', opacity: 0 }, svg);
    const legenda = caixa.querySelector('.legenda');
    const contador = caixa.querySelector('.contador');
    const botaoPlay = caixa.querySelector('[data-acao="play"]');
    let atual = -1;
    let timer = null;
    let quadro = null;

    const descrever = (p) => {
      if (p.tipo === 'nota') return `📝 ${textoSimples(p.texto)}`;
      const de = textoSimples(dados.participantes[p.de].nome);
      const para = textoSimples(dados.participantes[p.para].nome);
      return p.de === p.para ? `${de}: ${textoSimples(p.texto)}` : `${de} → ${para}: ${textoSimples(p.texto)}`;
    };

    const animarLinha = ({ linha }) => {
      if (!linha || reduzido) return;
      const total = linha.getTotalLength();
      linha.style.transition = 'none';
      linha.style.strokeDasharray = `${total}`;
      linha.style.strokeDashoffset = `${total}`;
      linha.getBoundingClientRect();
      linha.style.transition = 'stroke-dashoffset .7s ease';
      linha.style.strokeDashoffset = '0';
      const inicio = performance.now();
      cancelAnimationFrame(quadro);
      const passo = (agora) => {
        const t = Math.min(1, (agora - inicio) / 700);
        const ponto = linha.getPointAtLength(total * t);
        pacote.setAttribute('cx', ponto.x);
        pacote.setAttribute('cy', ponto.y);
        pacote.setAttribute('opacity', t < 1 ? 1 : 0);
        if (t < 1) quadro = requestAnimationFrame(passo);
        else { linha.style.strokeDasharray = ''; linha.style.strokeDashoffset = ''; linha.style.transition = ''; }
      };
      quadro = requestAnimationFrame(passo);
    };

    const ir = (indice) => {
      atual = Math.max(-1, Math.min(grupos.length - 1, indice));
      grupos.forEach(({ g }, i) => {
        g.classList.toggle('visivel', i < atual);
        g.classList.toggle('atual', i === atual);
      });
      if (atual >= 0) animarLinha(grupos[atual]);
      else pacote.setAttribute('opacity', 0);
      legenda.innerHTML = atual < 0
        ? '<small>Pronto para começar</small>Clique em ▶ para ver o fluxo passo a passo.'
        : `<small>Passo ${atual + 1}${grupos[atual].passo.bloco ? ' · caso: ' + grupos[atual].passo.bloco : ''}</small>`;
      if (atual >= 0) legenda.append(descrever(grupos[atual].passo));
      contador.textContent = `${atual + 1} / ${grupos.length}`;
    };

    const parar = () => { clearInterval(timer); timer = null; botaoPlay.textContent = '▶'; botaoPlay.setAttribute('aria-label', 'Reproduzir'); };
    const tocar = () => {
      if (atual >= grupos.length - 1) ir(-1);
      botaoPlay.textContent = '⏸';
      botaoPlay.setAttribute('aria-label', 'Pausar');
      ir(atual + 1);
      timer = setInterval(() => (atual >= grupos.length - 1 ? parar() : ir(atual + 1)), 2200);
    };

    caixa.querySelector('.controles').addEventListener('click', (evento) => {
      const acao = evento.target.closest('button')?.dataset.acao;
      if (!acao) return;
      if (acao === 'play') return timer ? parar() : tocar();
      parar();
      if (acao === 'inicio') ir(-1);
      if (acao === 'anterior') ir(atual - 1);
      if (acao === 'proximo') ir(atual + 1);
    });

    ir(-1);
    return { tocar };
  }

  document.querySelectorAll('.com-animacao').forEach((bloco) => {
    const botao = bloco.querySelector('.ver-animacao');
    const caixa = bloco.querySelector('.animacao');
    const figura = bloco.querySelector('figure img');
    let animacao = null;
    botao.addEventListener('click', () => {
      const abrir = caixa.hidden;
      caixa.hidden = !abrir;
      if (figura) figura.hidden = abrir;
      botao.textContent = abrir ? '✕ Voltar para a figura' : '▶ Ver o fluxo animado, passo a passo';
      if (abrir) {
        animacao ??= montarSequencia(caixa);
        animacao.tocar();
      }
    });
  });
})();
