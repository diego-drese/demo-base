#!/usr/bin/env bash
# Cria um projeto novo a partir do demo-base (ADR-013, docs/NOVO-PROJETO.md).
#
#   infra/scripts/new-project.sh <slug> "<Nome do Produto>" <destino>
#   ex.: infra/scripts/new-project.sh loja-joao "Loja do João" ~/projects/loja-joao
#
# - slug: minúsculas e hífen. Vira o endereço (http://<slug>.localhost, pelo NPM local, ADR-014), o nome dos pacotes
#   (@slug/*) e do banco (slug_com_underline).
# - Sem portas por projeto: só o MySQL fica em 127.0.0.1, numa porta livre escolhida aqui (333xx).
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
SRC=$(cd "$(dirname "$0")/../.." && pwd)

if ! [[ $SLUG =~ ^[a-z][a-z0-9-]*$ ]]; then
  echo "slug inválido: use minúsculas, números e hífen (ex.: meu-sistema)" >&2
  exit 1
fi
if [ -e "$DEST" ] && [ -n "$(ls -A "$DEST" 2>/dev/null)" ]; then
  echo "o destino já existe e não está vazio: $DEST" >&2
  exit 1
fi

SNAKE=${SLUG//-/_}

echo "→ Copiando $SRC para $DEST (só o que está no Git: nada de .env, dependências, backups ou fotos do dev)"
mkdir -p "$DEST"
if [ -n "$(git -C "$SRC" status --porcelain)" ]; then
  echo "  atenção: há mudanças sem commit no demo-base; elas NÃO vão para o projeto novo." >&2
fi
git -C "$SRC" ls-files -z | rsync -a --from0 --files-from=- 2> >(grep -v "skipping excluded file" >&2) \
  --exclude 'docs/discovery/' --exclude 'docs/adr/' \
  --exclude 'docs/00-PROPOSTA.md' --exclude 'docs/17-OPEN-DECISIONS.md' \
  --exclude 'docs/NOVO-PROJETO.md' --exclude 'docs/CHATGPT.md' --exclude 'docs/dist/' \
  --exclude 'infra/scripts/new-project.sh' --exclude 'infra/scripts/docs-bundle.sh' \
  "$SRC/" "$DEST/"

echo "→ Tirando do CLAUDE.md e do README o que só vale no demo-base"
perl -0pi -e 's/\n<!-- demo-base:inicio.*?<!-- demo-base:fim -->\n//s' "$DEST/CLAUDE.md"
perl -0pi -e 's/<!-- demo-base:inicio.*?<!-- demo-base:fim -->\n\n?//s' "$DEST/README.md"
perl -pi -e 's/^new-project:.*\n//; s/^docs-bundle:.*\n//; s/^\t(infra\/scripts\/new-project|infra\/scripts\/docs-bundle).*\n//; s/ new-project docs-bundle//' "$DEST/Makefile"

echo "→ Trocando nomes: demo-base → $SLUG, demo_base → $SNAKE, Demo Base → $TITLE"
cd "$DEST"
FILES=$(grep -rIl --exclude-dir=.git -e 'demo-base' -e 'demo_base' -e 'Demo Base' . || true)
export NP_SLUG=$SLUG NP_SNAKE=$SNAKE NP_TITLE=$TITLE
for f in $FILES; do
  # Os nomes vão por variável de ambiente: o título pode ter espaço, acento ou símbolo sem quebrar o perl.
  perl -pi -e 's/demo-base/$ENV{NP_SLUG}/g; s/demo_base/$ENV{NP_SNAKE}/g; s/Demo Base/$ENV{NP_TITLE}/g' "$f"
done

# Citações às decisões da casca: "ADR-016" vira "demo-base ADR-016", para não confundir com as ADRs do projeto novo
# (que começam do 001) e deixar claro que a decisão está no repositório do demo-base (ADR-013).
FILES=$(grep -rIlE --exclude-dir=.git --exclude-dir=adr 'ADR-[0-9]{3}' . || true)
for f in $FILES; do
  perl -pi -e 's/(?<![\w-])ADR-(\d{3})/demo-base ADR-$1/g' "$f"
done

# Porta do MySQL (a única publicada): a primeira livre a partir de 33361, olhando os outros projetos e o que está no ar.
USED=$( (grep -rhoE '\b333[0-9]{2}\b' "$(dirname "$SRC")"/*/compose.yaml "$(dirname "$SRC")"/*/docker-compose*.yml 2>/dev/null; \
         lsof -nP -iTCP -sTCP:LISTEN 2>/dev/null | grep -oE ':333[0-9]{2} ' | tr -d ': ') | sort -u)
MYSQL_PORT=33361
while echo "$USED" | grep -qx "$MYSQL_PORT"; do MYSQL_PORT=$((MYSQL_PORT + 1)); done
echo "→ MySQL do projeto em 127.0.0.1:$MYSQL_PORT"
FILES=$(grep -rIl --exclude-dir=.git '33360' . || true)
for f in $FILES; do
  perl -pi -e "s/\b33360\b/$MYSQL_PORT/g" "$f"
done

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
Uma citação "demo-base ADR-0xx" no código ou nos documentos aponta para a decisão da casca, no repositório demo-base
(`docs/adr`), e serve só para saber de onde veio.
EOF

echo "→ Git novo (branch main)"
git init -q -b main

echo
echo "Pronto: $DEST"
echo "Próximos passos:"
echo "  cd $DEST && make setup && make up     # http://$SLUG.localhost"
echo "  git add -A && git commit -m \"Projeto criado a partir do demo-base\""
