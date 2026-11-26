#!/usr/bin/env bash
# Cria um projeto novo a partir do demo-base (ADR-013, docs/NOVO-PROJETO.md).
#
#   infra/scripts/new-project.sh <slug> "<Nome do Produto>" <destino> [faixa-de-portas]
#   ex.: infra/scripts/new-project.sh rodaro2 "Rodaro" ~/projects/rodaro2 7
#
# - slug: minúsculas e hífen (vira nome de pasta, pacotes @slug/*, banco slug_com_underline).
# - faixa de portas: um dígito X. API 80X0, web 80X1, portal 80X2, Mailpit 80X8 (SMTP 10X8), MySQL 333X0, Redis 633X0.
#   O demo-base usa 6. Confira antes se a faixa está livre (docs/NOVO-PROJETO.md).
#
# Copia só a "documentação viva" e o código. Não leva .git, dependências instaladas nem o histórico de decisões do
# demo-base (docs/discovery, docs/adr, 00-PROPOSTA, 17-OPEN-DECISIONS).
set -euo pipefail

if [ $# -lt 3 ]; then
  sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//'
  exit 1
fi

SLUG=$1
TITLE=$2
DEST=$3
SLOT=${4:-}
SRC=$(cd "$(dirname "$0")/../.." && pwd)

if ! [[ $SLUG =~ ^[a-z][a-z0-9-]*$ ]]; then
  echo "slug inválido: use minúsculas, números e hífen (ex.: meu-sistema)" >&2
  exit 1
fi
if [ -n "$SLOT" ] && ! [[ $SLOT =~ ^[0-9]$ ]]; then
  echo "faixa de portas inválida: um dígito de 0 a 9" >&2
  exit 1
fi
if [ -e "$DEST" ] && [ -n "$(ls -A "$DEST" 2>/dev/null)" ]; then
  echo "o destino já existe e não está vazio: $DEST" >&2
  exit 1
fi

SNAKE=${SLUG//-/_}

echo "→ Copiando $SRC para $DEST"
mkdir -p "$DEST"
rsync -a \
  --exclude '.git/' --exclude 'node_modules/' --exclude '.pnpm-store/' --exclude 'vendor/' \
  --exclude 'dist/' --exclude '.idea/' --exclude '.DS_Store' \
  --exclude 'apps/api/.env' --exclude 'apps/api/storage/logs/*.log' \
  --exclude 'apps/api/storage/framework/*-heartbeat' \
  --exclude 'docs/discovery/' --exclude 'docs/adr/' \
  --exclude 'docs/00-PROPOSTA.md' --exclude 'docs/17-OPEN-DECISIONS.md' \
  --exclude 'docs/NOVO-PROJETO.md' --exclude 'docs/CHATGPT.md' --exclude 'docs/dist/' \
  --exclude 'infra/scripts/new-project.sh' --exclude 'infra/scripts/docs-bundle.sh' \
  "$SRC/" "$DEST/"

echo "→ Tirando do CLAUDE.md o bloco que só vale no demo-base"
perl -0pi -e 's/\n<!-- demo-base:inicio.*?<!-- demo-base:fim -->\n//s' "$DEST/CLAUDE.md"
perl -pi -e 's/^new-project:.*\n//; s/^docs-bundle:.*\n//; s/^\t(infra\/scripts\/new-project|infra\/scripts\/docs-bundle).*\n//; s/ new-project docs-bundle//' "$DEST/Makefile"

echo "→ Trocando nomes: demo-base → $SLUG, demo_base → $SNAKE, Demo Base → $TITLE"
cd "$DEST"
FILES=$(grep -rIl --exclude-dir=.git -e 'demo-base' -e 'demo_base' -e 'Demo Base' . || true)
export NP_SLUG=$SLUG NP_SNAKE=$SNAKE NP_TITLE=$TITLE
for f in $FILES; do
  # Os nomes vão por variável de ambiente: o título pode ter espaço, acento ou símbolo sem quebrar o perl.
  perl -pi -e 's/demo-base/$ENV{NP_SLUG}/g; s/demo_base/$ENV{NP_SNAKE}/g; s/Demo Base/$ENV{NP_TITLE}/g' "$f"
done

if [ -n "$SLOT" ]; then
  echo "→ Portas na faixa $SLOT"
  FILES=$(grep -rIlE --exclude-dir=.git '8060|8061|8062|8068|1068|33360|63360' . || true)
  for f in $FILES; do
    perl -pi -e "s/\b8060\b/80${SLOT}0/g; s/\b8061\b/80${SLOT}1/g; s/\b8062\b/80${SLOT}2/g; s/\b8068\b/80${SLOT}8/g; s/\b1068\b/10${SLOT}8/g; s/\b33360\b/333${SLOT}0/g; s/\b63360\b/633${SLOT}0/g" "$f"
  done
fi

echo "→ Documentação do projeto novo (as decisões de negócio dele começam do zero)"
mkdir -p docs/discovery/perguntas docs/adr
cat > docs/discovery/DIARIO.md <<EOF
# Diário

## $(date +%Y-%m-%d) — Início

- Projeto criado a partir do demo-base (casca: login, usuários, perfis e permissões, auditoria, componentes).
- O que a casca já traz: \`docs/ARQUITETURA.md\`, \`docs/PADROES.md\`, \`docs/01-ESCOPO-V1.md\`.

**Próximo passo:** rodada 01 de perguntas de negócio em \`docs/discovery/perguntas/rodada-01.md\`.
EOF
cat > docs/17-OPEN-DECISIONS.md <<'EOF'
# Decisões em aberto

| OD | Assunto | Pergunta | Bloqueia |
|---|---|---|---|
EOF
cat > docs/adr/README.md <<'EOF'
# ADRs

Uma decisão por arquivo: `ADR-001-titulo-curto.md`, com Status, Data, Origem e a decisão em tópicos.
As decisões da casca já estão em `docs/ARQUITETURA.md` e `docs/PADROES.md`; aqui entram só as deste projeto.
EOF

echo "→ Git novo (branch main)"
git init -q -b main

echo
echo "Pronto: $DEST"
echo "Próximos passos:"
echo "  cd $DEST && make setup && make up && make web"
echo "  git add -A && git commit -m \"Projeto criado a partir do demo-base\""
