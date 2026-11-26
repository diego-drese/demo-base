# ADR-012 — Componentes extras, estados e cidades, Horizon, Pulse, backup, exemplo e manual

**Status:** ACEITA; exportar sai em fluxo, sem fila (ADR-015) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 05 (perguntas 2 a 4). Resolve OD-14 a OD-16.
"Com isso teremos uma casca para iniciar": **o escopo da v1 está fechado.**

## Select2 (busca remota, múltipla e dependente)
- `UiSelect2`: um componente para escolha única ou múltipla (`multiple`). Base: o `UiMultiSelect` do seadv2 (etiquetas,
  modo remoto).
- **Sempre busca no servidor e limitada:**
  - traz 10 itens; conforme a pessoa digita, filtra de novo (espera 250 ms entre as teclas);
  - a lista mostra "mostrando 10 de 5.570, continue digitando".
  - Nunca carrega a lista inteira.
- **Dependente:** `depends-on` passa os valores de outro campo para a busca. Ex.: estados = [SC, RS] → cidades só desses
  estados. Se um estado sai da seleção, as cidades dele saem também.
- Na API:
  - um endpoint padrão `GET /api/v1/options/{source}?q=&ids=&limit=10&<filtro>=` com uma classe por fonte
    (`app/Http/Options/*`);
  - `ids` devolve o rótulo dos já escolhidos (para abrir o formulário de edição);
  - o limite máximo é 50, imposto no servidor.
- No Resource: `Field::select2('cities', 'Cidades')->source('cities')->multiple()->dependsOn('states')`.

## Estados e cidades do IBGE
- Tabelas `states` e `cities` (código IBGE, sigla, nome, região; nome sem acento para busca).
- A carga vem de um **arquivo no repositório** (`database/data/ibge-municipios.json`), para o `make setup` funcionar sem
  internet e os testes serem estáveis.
- O comando `php artisan ibge:sync` atualiza pela API de localidades do IBGE. Base: `ImportCities` do seadv2, com upsert
  pelo código.
- Fontes de opções prontas: `states` e `cities`, esta dependente de `states`. CEP (`usePostalCode` do rodaro) preenche o
  estado e a cidade pelo código.

## Gráficos, intervalo de datas e exportar
- **Gráficos:** nenhum projeto usa biblioteca (o seadv2 desenha SVG à mão).
  - Padrão adotado: **Chart.js + vue-chartjs**, a biblioteca mais comum, com bastante material para manutenção sem IA.
  - Componente `UiChart` (barras, linhas, pizza/rosca) que usa as cores do tema e funciona no modo escuro.
  - `UiStatCard` para números.
- **Intervalo de datas:** `UiDateRange` ("de … até") com atalhos: hoje, ontem, 7 dias, 30 dias, este mês, mês passado.
  Vai para a URL como `de=2026-11-01&ate=2026-11-30`. No Resource é um filtro: `Filter::dateRange('created_at')`.
- **Exportar:** botão "Exportar" em toda lista Resource, que exporta exatamente o que está filtrado. Formatos:
  - CSV com BOM e `;`, para o Excel abrir com acento;
  - `.xlsx` via `openspout/openspout`, em fluxo, sem carregar tudo na memória.

  Base: `CsvExport` do seadv2. Acima de 10 mil linhas, gera em fila e avisa quando pronto. Exportar exige a permissão da tela.

## Operação: Horizon, Pulse e backup
> Revisto pelos ADR-019 e ADR-024: tudo isso fica no menu **Sistema**, só para o super administrador (`system.panel`).

- **Horizon** (filas no Redis) e **Pulse** (desempenho) instalados e configurados.
  - Abrem em `/horizon` e `/pulse`. O Caddy do `apps/web` encaminha essas rotas, como faz com `/api`, e por isso usam a
    mesma sessão.
  - Permissões `operations.horizon` e `operations.pulse`.
  - O menu "Operação" do `apps/web` leva até eles.
- **Backup do banco:** `spatie/laravel-backup`, diário, com limpeza pela política de retenção. O disco é configurável
  (`BACKUP_DISK`: local no dev, S3 em produção). Falha avisa por e-mail.
  - Tela "Backups": listar, baixar, rodar agora. Permissão `backups.manage`.
  - Base: o `BackupController` do rodaro, que substituiu o pacote do Nova depois da revisão de segurança de 2026-11-23.

## Módulo de exemplo "Contatos" (OD-14 → a)
- Módulo `app/Domain/Example` + Resource `Contacts` + rotas próprias + permissões `example.contacts.*`.
- Campos: tipo (pessoa/empresa), nome, CPF/CNPJ, telefone, CEP → endereço, estado e cidade (select2 dependente),
  etiquetas (select2 múltiplo), limite de crédito (moeda), observações (editor), foto, data de nascimento/fundação.
- Lista com pílulas, filtros, intervalo de datas e exportar. Ficha com histórico (`Audited`).
- No `apps/web` há um painel de exemplo com `UiChart` e `UiStatCard` sobre os contatos.
- **`make remove-example`** apaga o módulo, as migrations, as rotas, o menu e as permissões. Um teste do CI garante que o
  base continua passando sem ele.

## Manual de padrões (OD-16 → a)
- `docs/PADROES.md`, escrito junto com cada bloco (não no fim). Receitas com os arquivos a mexer, na ordem:
  - criar uma tela Resource; criar uma tela Vue;
  - criar uma permissão; criar um campo;
  - criar uma fonte de select2;
  - auditar um modelo; exportar;
  - criar um componente; rodar backup e restaurar;
  - subir em produção.
- O exemplo "Contatos" é a referência que o manual cita.

## Componentes do inventário
Ficam todos (o Diego não tirou nenhum).
