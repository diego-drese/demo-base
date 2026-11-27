#!/usr/bin/env bash
# Tira o módulo de EXEMPLO "Contatos" (ADR-026): as pastas dele e as linhas marcadas nos arquivos da casca.
#   Linha com "[exemplo]" sai; tudo entre "[exemplo:inicio]" e "[exemplo:fim]" sai.
# Uso: make remove-example (pede confirmação) · no CI: infra/scripts/remove-example.sh --sim
set -euo pipefail
cd "$(dirname "$0")/../.."

if [ "${1:-}" != "--sim" ]; then
  read -r -p "Isto APAGA o exemplo Contatos (código, telas, testes e migration). Digite sim para seguir: " ok
  [ "$ok" = "sim" ] || { echo "Nada foi apagado."; exit 1; }
fi

PASTAS=(
  apps/api/app/Domain/Example
  apps/api/app/Http/Panel/Resources/Example
  apps/api/app/Http/Controllers/Api/V1/Example
  apps/api/database/migrations/example
  apps/api/database/factories/ContactFactory.php
  apps/api/database/seeders/ExampleSeeder.php
  apps/api/routes/modules/example.php
  apps/api/tests/Feature/Example
  apps/web/src/views/example
  apps/web/src/example.test.ts
  apps/api/resources/manual/web/telas/contatos.md
  apps/api/resources/manual/web/telas/painel-de-contatos.md
)
for p in "${PASTAS[@]}"; do
  rm -rf "$p"
done

# As linhas marcadas (só arquivos de texto do projeto; nunca vendor, node_modules ou docs).
grep -rl --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=dist --exclude-dir=docs -e '\[exemplo' apps Makefile infra 2>/dev/null \
  | grep -v 'infra/scripts/remove-example.sh' \
  | while read -r file; do
      perl -0pi -e 's/^[^\n]*\[exemplo:inicio\].*?\[exemplo:fim\][^\n]*\n//gms; s/^[^\n]*\[exemplo\][^\n]*\n//gm' "$file"
      echo "  ajustado: $file"
    done

# O próprio comando sai do Makefile.
perl -0pi -e 's/^remove-example:.*?\n(\t[^\n]*\n)*\n?//ms; s/ seed-example remove-example//; s/\n{3,}/\n\n/g' Makefile

echo "Exemplo removido."
echo "Banco de dev: rode 'make fresh' (a tabela contacts some). As permissões example.* viram órfãs no próximo 'make migrate'."
SOBRA=$(grep -rln --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=dist -e 'Domain\\Example' -e 'example\.contacts' apps 2>/dev/null || true)
if [ -n "$SOBRA" ]; then
  echo "Atenção: ainda há referências ao exemplo em:"; echo "$SOBRA"; exit 1
fi
