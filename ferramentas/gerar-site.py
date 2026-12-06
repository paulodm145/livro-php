#!/usr/bin/env python3
"""Gera o site do livro (HTML puro) a partir dos capítulos em Markdown.

Uso, na raiz do repositório:  python3 ferramentas/gerar-site.py
Requer: Python 3.10+ e Pandoc 3.
Saída: pasta site/, pronta para ser copiada para qualquer servidor web
(todos os links são relativos, então ela funciona dentro de uma subpasta).
"""
from __future__ import annotations

import html
import json
import re
import shutil
import subprocess
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
CAPITULOS = RAIZ / 'capitulos'
FIGURAS = RAIZ / 'figuras'
MODELOS = RAIZ / 'ferramentas' / 'site'
SAIDA = RAIZ / 'site'

SUMARIO = json.loads((MODELOS / 'sumario.json').read_text(encoding='utf-8'))


# ---------------------------------------------------------------- utilidades

def titulo_do_markdown(arquivo: Path) -> str:
    for linha in arquivo.read_text(encoding='utf-8').splitlines():
        if linha.startswith('# '):
            return linha[2:].strip()
    return arquivo.stem


def sem_prefixo(titulo: str) -> str:
    """'Capítulo 11: Introdução à POO' -> 'Introdução à POO'."""
    return re.sub(r'^Capítulo \d+:\s*', '', titulo)


def pandoc(arquivo: Path) -> tuple[str, str]:
    """Converte um capítulo e devolve (sumário do capítulo, corpo)."""
    saida = subprocess.run(
        ['pandoc', str(arquivo), '--from=markdown', '--to=html5', '--toc', '--toc-depth=2',
         f'--template={MODELOS / "fragmento.html"}', '--wrap=none'],
        capture_output=True, text=True, check=True,
    ).stdout
    toc, corpo = saida.split('<!--CORPO-->', 1)
    toc = toc.strip()
    # O primeiro item do sumário é o título do capítulo (h1): fica só a lista de dentro dele
    if m := re.fullmatch(r'<ul>\s*<li>.*?(<ul>.*</ul>)\s*</li>\s*</ul>', toc, flags=re.S):
        toc = m[1]
    return toc, corpo.strip()


# ------------------------------------------------- animações dos diagramas

def ler_sequencia(fonte: Path) -> dict | None:
    """Lê um sequenceDiagram do Mermaid e devolve os participantes e os passos."""
    linhas = [l.strip() for l in fonte.read_text(encoding='utf-8').splitlines()]
    if not linhas or linhas[0] != 'sequenceDiagram':
        return None

    limpar = lambda t: t.replace('#quot;', '"').strip()
    participantes, apelidos, passos, bloco = [], {}, [], None

    for linha in linhas[1:]:
        if m := re.match(r'(participant|actor)\s+(\S+)(?:\s+as\s+(.+))?$', linha):
            apelidos[m[2]] = len(participantes)
            participantes.append({'nome': limpar(m[3] or m[2]), 'ator': m[1] == 'actor'})
        elif m := re.match(r'(alt|else|opt|loop)\s*(.*)$', linha):
            bloco = limpar(m[2]) or None
        elif linha == 'end':
            bloco = None
        elif m := re.match(r'Note\s+(over|right of|left of)\s+([^:]+):\s*(.+)$', linha):
            quem = [apelidos[a.strip()] for a in m[2].split(',')]
            passos.append({'tipo': 'nota', 'de': min(quem), 'para': max(quem),
                           'texto': limpar(m[3]), 'bloco': bloco})
        elif m := re.match(r'(\S+?)\s*(-->>|->>)\s*(\S+?)\s*:\s*(.+)$', linha):
            passos.append({'tipo': 'msg', 'de': apelidos[m[1]], 'para': apelidos[m[3]],
                           'volta': m[2] == '-->>', 'texto': limpar(m[4]), 'bloco': bloco})

    return {'participantes': participantes, 'passos': passos}


def inserir_animacoes(corpo: str) -> tuple[str, int]:
    total = 0

    def trocar(m: re.Match) -> str:
        nonlocal total
        figura = m[0]
        src = re.search(r'src="\.\./figuras/(cap\d+)/([\w-]+)\.png"', figura)
        if not src:
            return figura
        fonte = FIGURAS / 'fontes' / src[1] / f'{src[2]}.mmd'
        dados = ler_sequencia(fonte) if fonte.exists() else None
        if not dados:
            return figura
        total += 1
        json_attr = html.escape(json.dumps(dados, ensure_ascii=False), quote=True)
        return (f'<div class="com-animacao">{figura}'
                f'<div class="animacao" data-sequencia="{json_attr}" hidden></div>'
                '<button type="button" class="ver-animacao">▶ Ver o fluxo animado, passo a passo</button></div>')

    return re.sub(r'<figure>.*?</figure>', trocar, corpo, flags=re.S), total


# ------------------------------------------------------------ pós-processo

CAIXAS = {'Boa prática': 'boa-pratica', 'Cuidado': 'cuidado', 'Novidade': 'novidade'}


def melhorar(corpo: str) -> str:
    # Caixas de destaque: > **Boa prática:** ... vira <aside class="caixa boa-pratica">
    def caixa(m: re.Match) -> str:
        conteudo = m[1]
        for rotulo, classe in CAIXAS.items():
            if re.match(rf'\s*<p><strong>{rotulo}', conteudo):
                return f'<aside class="caixa {classe}">{conteudo}</aside>'
        return m[0]

    corpo = re.sub(r'<blockquote>(.*?)</blockquote>', caixa, corpo, flags=re.S)
    # Tabelas largas ganham rolagem horizontal no celular
    corpo = re.sub(r'(<table.*?</table>)', r'<div class="tabela">\1</div>', corpo, flags=re.S)
    # Imagens carregam sob demanda
    corpo = corpo.replace('<img src=', '<img loading="lazy" src=')
    # O h1 do capítulo vira o cabeçalho da página (é montado à parte)
    corpo = re.sub(r'<h1[^>]*>.*?</h1>', '', corpo, count=1, flags=re.S)
    return corpo


# --------------------------------------------------------------- páginas

def pagina(titulo: str, conteudo: str, raiz: str, classe: str = '', lateral: str = '') -> str:
    livro = html.escape(SUMARIO['titulo'])
    return f'''<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{html.escape(titulo)} · {livro}</title>
<meta name="description" content="{html.escape(SUMARIO['subtitulo'])}">
<link rel="stylesheet" href="{raiz}assets/livro.css">
<script>document.documentElement.dataset.tema = localStorage.getItem('tema') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'escuro' : 'claro');</script>
<script src="{raiz}assets/livro.js" defer></script>
</head>
<body class="{classe}">
<header class="topo">
  <a class="marca" href="{raiz}index.html"><span class="logo">&lt;?php</span> {livro}</a>
  <nav>
    <a href="{raiz}index.html#sumario">Sumário</a>
    <a href="{SUMARIO['repositorio']}" rel="noopener">Código</a>
    <button type="button" class="tema" aria-label="Alternar tema claro e escuro"></button>
  </nav>
  <div class="progresso" aria-hidden="true"></div>
</header>
<div class="corpo">{lateral}<main>{conteudo}</main></div>
<footer class="rodape">
  <p>© 2026 {html.escape(SUMARIO['autor'])}. Livro em andamento: novos capítulos são publicados à medida que são escritos.</p>
</footer>
</body>
</html>
'''


def gerar() -> None:
    if SAIDA.exists():
        shutil.rmtree(SAIDA)
    (SAIDA / 'capitulos').mkdir(parents=True)
    shutil.copytree(MODELOS / 'assets', SAIDA / 'assets')

    # Lista de leitura, na ordem do livro: abertura + capítulos publicados
    leitura = []
    for item in SUMARIO['abertura']:
        leitura.append({'arquivo': item['arquivo'], 'rotulo': item['titulo'], 'numero': None})
    for parte in SUMARIO['partes']:
        for numero, titulo, _ in parte['capitulos']:
            achados = sorted(CAPITULOS.glob(f'{numero:02d}-*.md'))
            if achados:
                md = achados[0]
                leitura.append({'arquivo': md.stem, 'numero': numero,
                                'rotulo': sem_prefixo(titulo_do_markdown(md))})

    animacoes = 0
    for i, item in enumerate(leitura):
        md = CAPITULOS / f"{item['arquivo']}.md"
        toc, corpo = pandoc(md)
        corpo, n = inserir_animacoes(melhorar(corpo))
        animacoes += n

        anterior = leitura[i - 1] if i > 0 else None
        proximo = leitura[i + 1] if i + 1 < len(leitura) else None
        link = lambda c, seta, lado: (
            f'<a class="{lado}" href="{c["arquivo"]}.html"><small>{seta}</small>{html.escape(rotulo_curto(c))}</a>'
            if c else '<span></span>')

        cabecalho = (f'<p class="sobretitulo">Capítulo {item["numero"]}</p>' if item['numero'] else '')
        cabecalho += f'<h1>{html.escape(item["rotulo"])}</h1>'
        if item['numero']:
            pasta = f"{SUMARIO['repositorio']}/tree/main/codigo/cap{item['numero']:02d}"
            cabecalho += f'<p class="acoes-capitulo"><a href="{pasta}" rel="noopener">Código do capítulo no GitHub ↗</a></p>'

        navegacao = f'<nav class="paginacao">{link(anterior, "← Anterior", "anterior")}{link(proximo, "Próximo →", "proximo")}</nav>'
        lateral = (f'<aside class="lateral"><p class="lateral-titulo">Neste capítulo</p>{toc}</aside>' if toc else '')
        conteudo = f'<article class="capitulo">{cabecalho}{corpo}</article>{navegacao}'

        (SAIDA / 'capitulos' / f"{item['arquivo']}.html").write_text(
            pagina(rotulo_curto(item), conteudo, '../', 'pagina-capitulo', lateral), encoding='utf-8')

    # Figuras usadas pelos capítulos (só os PNGs, sem as fontes)
    for png in FIGURAS.glob('cap*/*.png'):
        destino = SAIDA / 'figuras' / png.parent.name / png.name
        destino.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(png, destino)

    (SAIDA / 'index.html').write_text(pagina('Início', capa(leitura), '', 'pagina-capa'), encoding='utf-8')
    print(f'Site gerado em {SAIDA.relative_to(RAIZ)}/: {len(leitura)} páginas, {animacoes} animações.')


def rotulo_curto(item: dict) -> str:
    return f"Cap. {item['numero']}: {item['rotulo']}" if item['numero'] else item['rotulo']


def capa(leitura: list[dict]) -> str:
    publicados = {c['numero']: c for c in leitura if c['numero']}
    total = sum(len(p['capitulos']) for p in SUMARIO['partes'])
    primeiro = leitura[0]['arquivo']

    partes = []
    for parte in SUMARIO['partes']:
        itens = []
        for numero, titulo, projeto in parte['capitulos']:
            if numero in publicados:
                c = publicados[numero]
                itens.append(f'<li class="publicado"><a href="capitulos/{c["arquivo"]}.html">'
                             f'<span class="num">{numero}</span><span><strong>{html.escape(c["rotulo"])}</strong>'
                             f'<small>Projeto: {html.escape(projeto)}</small></span></a></li>')
            else:
                itens.append(f'<li class="em-breve"><div><span class="num">{numero}</span><span><strong>{html.escape(titulo)}</strong>'
                             f'<small>Em breve</small></span></div></li>')
        partes.append(f'<section class="parte"><h3>{html.escape(parte["titulo"])}</h3><ol>{"".join(itens)}</ol></section>')

    abertura = ''.join(f'<a href="capitulos/{a["arquivo"]}.html">{html.escape(a["titulo"])}</a>' for a in SUMARIO['abertura'])

    return f'''
<section class="capa">
  <div class="capa-texto">
    <p class="sobretitulo">PHP 8.6 · Docker · PostgreSQL</p>
    <h1>{html.escape(SUMARIO['titulo'])}</h1>
    <p class="subtitulo">{html.escape(SUMARIO['subtitulo'])}</p>
    <p class="autor">{html.escape(SUMARIO['autor'])}</p>
    <p class="botoes"><a class="botao" href="capitulos/{primeiro}.html">Começar a leitura</a>
      <a class="botao secundario" href="#sumario">Ver o sumário</a></p>
    <p class="andamento"><span style="--p:{len(publicados) / total:.3f}"></span>{len(publicados)} de {total} capítulos publicados</p>
  </div>
  <pre class="capa-codigo" aria-hidden="true"><code><span class="kw">&lt;?php</span>

<span class="kw">declare</span>(strict_types=<span class="dv">1</span>);

<span class="va">$leitor</span> = <span class="kw">new</span> <span class="dt">Leitor</span>(nome: <span class="st">'Você'</span>);
<span class="va">$livro</span>
    |&gt; <span class="fu">ler</span>(...)
    |&gt; <span class="fu">praticar</span>(...)
    |&gt; <span class="fu">construirUmBlog</span>(...);

<span class="kw">echo</span> <span class="st">"Bem-vindo ao PHP moderno!"</span>;<span class="cursor">▌</span></code></pre>
</section>
<section class="sumario" id="sumario">
  <h2>Sumário</h2>
  <p class="abertura">{abertura}</p>
  <div class="partes">{"".join(partes)}</div>
</section>'''


if __name__ == '__main__':
    gerar()
