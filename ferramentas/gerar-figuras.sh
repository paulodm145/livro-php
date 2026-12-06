#!/usr/bin/env bash
# Gera as figuras PNG do livro a partir dos diagramas Mermaid.
# Uso: ferramentas/gerar-figuras.sh [capNN]
# Fontes: figuras/fontes/capNN/nome.mmd  ->  figuras/capNN/nome.png
set -euo pipefail

RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
MMDC="${MMDC:-npx -y -p @mermaid-js/mermaid-cli mmdc}"
PUPPETEER_CFG="$RAIZ/ferramentas/puppeteer.json"

# Usa o Chrome do sistema, se houver, em vez de baixar outro
if [ -z "${PUPPETEER_EXECUTABLE_PATH:-}" ]; then
    for c in google-chrome chromium chromium-browser; do
        if command -v "$c" >/dev/null; then export PUPPETEER_EXECUTABLE_PATH="$(command -v "$c")"; break; fi
    done
fi

for fonte in "$RAIZ"/figuras/fontes/${1:-*}/*.mmd; do
    cap="$(basename "$(dirname "$fonte")")"
    saida="$RAIZ/figuras/$cap/$(basename "$fonte" .mmd).png"
    mkdir -p "$(dirname "$saida")"
    echo "→ $cap/$(basename "$saida")"
    $MMDC -q -p "$PUPPETEER_CFG" -c "$RAIZ/ferramentas/mermaid.json" \
        -i "$fonte" -o "$saida" -s 3 -b white
done
