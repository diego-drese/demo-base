# ADR-015 — Como o Resource do rodaro entrou na casca

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 3. Detalha o ADR-011 e revê pontos do ADR-012.

## O que veio do rodaro, como está
- `Resource`: lista, pílulas de situação, busca, ficha e ações.
- `Field`, `Action`, `Outcome`.
- O controller genérico (lista, ficha, ação; recusa do domínio vira 422 legível).
- No front: `ResourceScreen`, `RecordDetail`, `ActionForm`, `FieldInput`, agora em `@demo-base/ui` para servir aos dois apps.

## O que mudou ou entrou
- **Cadastro pronto.** No rodaro, criar e editar eram ações escritas à mão em cada tela. Aqui:
  - o Resource declara `form()` + `create()` + `update()` e ganha sozinho os botões **Novo** e **Editar** (o Editar já
    vem preenchido);
  - `deletable()` + `delete()` ganha o **Excluir**, na ficha e em lote, só nos registros em que `deletable()` diz sim;
  - a permissão desses botões é `managePermission()`; a de ver é `permission()`.
- **Filtros visíveis** (`Filter::select`, `Filter::select2`, `Filter::dateRange`), além dos só pela URL
  (`Filter::hidden`, que é o que o rodaro tinha).
- **Colunas ordenáveis** (`sortable()` → `ordem=coluna` / `ordem=-coluna` na URL).
- **Tipos de campo novos:**
  - `select2`, com `dependsOn` (o servidor confere que o valor existe na fonte E vale para o campo de que depende);
  - `masked` (CPF, CNPJ, telefone, CEP; só dígitos);
  - `money` em centavos (inteiro);
  - `email`;
  - CEP que preenche o endereço (`postalCode()` + `address()`).
- **Fontes de opções:** `app/Http/Options/*` + `GET /api/v1/options/{fonte}`. Busca limitada (10 por padrão, no
  máximo 50) e `ids[]` para o nome dos já escolhidos.
- **Exportar** (`GET /api/v1/resources/{tela}/export?formato=csv|xlsx`): usa a mesma consulta da lista (`ListQuery`),
  então sai exatamente o que está filtrado.
  - Revê o ADR-012: não há fila para listas grandes. O arquivo sai em fluxo, de 500 em 500 linhas, sem estourar a
    memória. Fila e aviso por e-mail ficam para quando um projeto precisar.
- **Registro** em `config/screens.php` (telas e fontes), no lugar da constante do rodaro.
- **Permissões** são strings conferidas com `$user->can()`. As de cada tela entram no catálogo de permissões no bloco 6
  (o `permissions:sync` lê as rotas E as telas registradas).

## O que ficou de fora
- **Escopo por unidade/CNPJ** e "tela liberada sozinha" do rodaro: são regra de negócio dele. No base, quem tem a
  permissão vê todas as linhas; a tela que precisar restringir sobrescreve `query()`.
- **Wizard** (formulário em etapas): nenhuma tela do base precisa. O rodaro tem pronto (`Wizard.php`,
  `WizardController`, `WizardScreen.vue`). Traga quando um projeto precisar. Revê o ADR-011, que o listava.

## Onde mora a regra
A tela descreve; o domínio decide (ADR-016). `create()`, `update()`, `delete()` e o `run()` das ações chamam uma Action
de `app/Domain/<Modulo>/Actions`. A recusa é `DomainException` com a mensagem para a pessoa.
