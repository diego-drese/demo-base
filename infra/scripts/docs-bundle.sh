#!/usr/bin/env bash
# Junta a documentação viva do demo-base num arquivo só, para o "Projeto" do ChatGPT (docs/CHATGPT.md, ADR-013).
set -euo pipefail
cd "$(dirname "$0")/../.."
OUT=docs/dist/demo-base-conhecimento.md
mkdir -p docs/dist
{
  echo "# demo-base: conhecimento para planejar sistemas novos"
  echo
  echo "Gerado em $(date +%Y-%m-%d) a partir de ~/projects/demo-base (commit $(git rev-parse --short HEAD 2>/dev/null || echo '-'))."
  echo "Ordem: arquitetura, padrões, escopo da casca, componentes, instruções do agente."
  for f in docs/ARQUITETURA.md docs/PADROES.md docs/01-ESCOPO-V1.md docs/02-COMPONENTES.md CLAUDE.md; do
    echo
    echo "---"
    echo
    echo "<!-- arquivo: $f -->"
    echo
    # Rebaixa os títulos um nível para caberem num documento só, e tira o bloco interno do demo-base.
    perl -0pe 's/\n<!-- demo-base:inicio.*?<!-- demo-base:fim -->\n//s; s/^#/##/mg' "$f"
  done
} > "$OUT"
echo "Gerado: $OUT ($(wc -c < "$OUT" | tr -d ' ') bytes)"
