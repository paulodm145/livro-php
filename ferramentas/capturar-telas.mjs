// Gera as "telas" do livro: páginas web dentro de uma moldura de navegador
// e saídas de terminal dentro de uma moldura de janela.
//
// Uso:
//   node capturar-telas.mjs navegador <url-ou-arquivo.html> <saida.png> <url-exibida> [largura]
//   node capturar-telas.mjs terminal  <arquivo.txt>         <saida.png> [titulo]  [largura]
//   node capturar-telas.mjs html      <arquivo.html>        <saida.png> [-]       [largura]
//     (modo html: captura o elemento .figura de uma página própria, sem moldura)
//
// Requer: npm i playwright-core  (usa o Chrome instalado no sistema)
import { chromium } from 'playwright-core';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const [modo, entrada, saida, rotulo = '', largura = '900'] = process.argv.slice(2);
const executablePath = process.env.CHROME ?? '/usr/bin/google-chrome';
const browser = await chromium.launch({ executablePath, args: ['--no-sandbox'] });
const page = await browser.newPage({ locale: 'pt-BR', deviceScaleFactor: 2, viewport: { width: Number(largura) + 60, height: 600 } });

const escapar = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

const base = `
  body { margin: 0; padding: 24px; background: #fff; font-family: Helvetica, Arial, sans-serif; }
  .janela { width: ${largura}px; border: 1px solid #b8b8b8; border-radius: 10px; overflow: hidden;
            box-shadow: 0 4px 14px rgba(0,0,0,.15); }
  .barra { display: flex; align-items: center; gap: 8px; padding: 10px 14px; background: #ececec;
           border-bottom: 1px solid #cfcfcf; }
  .bola { width: 12px; height: 12px; border-radius: 50%; background: #c9c9c9; }
  .endereco { flex: 1; margin-left: 12px; padding: 5px 12px; background: #fff; border-radius: 6px;
              font-size: 14px; color: #333; border: 1px solid #d6d6d6; }
  .titulo { flex: 1; text-align: center; font-size: 13px; color: #555; margin-right: 52px; }
`;

if (modo === 'navegador') {
  const url = /^https?:/.test(entrada) ? entrada : pathToFileURL(resolve(entrada)).href;
  // Carrega a página sozinha para descobrir a altura do conteúdo
  await page.setViewportSize({ width: Number(largura), height: 400 });
  await page.goto(url);
  const altura = await page.evaluate(() => document.documentElement.scrollHeight);
  const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><style>${base}
      iframe { display: block; width: 100%; height: ${altura}px; border: 0; }</style></head>
    <body><div class="janela">
      <div class="barra"><span class="bola"></span><span class="bola"></span><span class="bola"></span>
        <span class="endereco">${escapar(rotulo)}</span></div>
      <iframe src="${url}"></iframe>
    </div></body></html>`;
  await page.setViewportSize({ width: Number(largura) + 60, height: 600 });
  await page.setContent(html, { waitUntil: 'load' });
} else if (modo === 'terminal') {
  const texto = readFileSync(entrada, 'utf8').replace(/\s+$/, '');
  const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><style>${base}
      .barra { background: #3a3a3a; border-bottom: 1px solid #222; }
      .bola { background: #6b6b6b; } .titulo { color: #ddd; }
      pre { margin: 0; padding: 16px 18px; background: #1e1e1e; color: #e6e6e6;
            font: 15px/1.45 "DejaVu Sans Mono", Menlo, Consolas, monospace; white-space: pre-wrap; }
      .cmd { color: #8fd18f; } .ent { color: #f0c674; }</style></head>
    <body><div class="janela">
      <div class="barra"><span class="bola"></span><span class="bola"></span><span class="bola"></span>
        <span class="titulo">${escapar(rotulo || 'Terminal')}</span></div>
      <pre>${formatarTerminal(texto)}</pre>
    </div></body></html>`;
  await page.setContent(html, { waitUntil: 'load' });
} else if (modo === 'html') {
  await page.setViewportSize({ width: Number(largura), height: 600 });
  await page.goto(pathToFileURL(resolve(entrada)).href);
  await page.locator('.figura').screenshot({ path: saida });
  await browser.close();
  console.log(`→ ${saida}`);
  process.exit(0);
} else {
  console.error('Modo desconhecido. Use "navegador", "terminal" ou "html".');
  process.exit(1);
}

await page.locator('.janela').screenshot({ path: saida });
await browser.close();
console.log(`→ ${saida}`);

// Linhas que começam com "$ " viram comandos (verde).
// Trechos entre [[ e ]] são o que o usuário digitou (amarelo).
function formatarTerminal(texto) {
  return texto.split('\n').map((linha) => {
    let l = escapar(linha);
    if (l.startsWith('$ ')) return `<span class="cmd">${l}</span>`;
    return l.replace(/\[\[(.*?)\]\]/g, '<span class="ent">$1</span>');
  }).join('\n');
}
