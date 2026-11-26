# Rodada 05: o padrão das telas

Avaliação da rodada 04: `docs/adr/ADR-010` (sem multi-empresa, auditoria de volta, permissões das rotas) e o inventário em
`docs/02-COMPONENTES.md`. Responda em **Resposta:** e peça "avalie a rodada 05".

## 1. Como se faz uma tela de lista/cadastro?
Hoje há dois padrões nos seus projetos:

- (a) **Resource do rodaro (como o Nova, mas nosso).** Cada tela é **uma classe PHP** (`app/Http/Panel/Resources/...`) que
  declara:
  - colunas, filtros em pílulas, busca;
  - campos do formulário, com os tipos: texto, moeda, editor, seleção múltipla, data, arquivo;
  - ações em lote e ficha lateral.

  Uma tela Vue única (`ResourceScreen.vue`) desenha todas as listas. Tela nova = um arquivo PHP, sem Vue. O rodaro fez mais
  de 70 telas assim.
  - Prós: todas as telas iguais; manutenção sem IA é "abrir a classe e mudar um campo".
  - Contras: tela fora do molde (mapa, painel, linha do tempo) continua sendo escrita à mão em Vue, com os componentes.
- (b) **Tela Vue escrita à mão** (seadv2, prospek). Cada tela é um `.vue` montado com `UiListLayout`, `UiDataTable`,
  `UiField`... e um controller na API.
  - Prós: liberdade total.
  - Contras: mais código por tela, e as telas tendem a ficar diferentes umas das outras.
- (c) **Os dois:** (a) para listas e cadastros, que são a maioria; (b) para telas especiais. As telas de usuários, perfis,
  auditoria e clientes do portal do base já nascem em (a), servindo de exemplo. **(recomendado)**

**Resposta:**
C
## 2. Módulo de exemplo
Para "começar de algum lugar", o base traz um módulo de exemplo que usa **todos** os componentes:
- moeda, múltipla busca, editor, data, foto/arquivo, CPF/CNPJ, CEP;
- lista com filtros, ficha, histórico;
- permissão própria.

Ele serve para copiar e para ver o padrão funcionando. Apaga-se com um comando (`make remove-example`) quando o projeto
começa de verdade.

- (a) Sim, com um cadastro genérico, ex.: **"Contatos"** (pessoa/empresa, documento, endereço, limite de crédito em R$,
  observações no editor, etiquetas). **(recomendado)**
- (b) Sim, com outro tema (dizer qual).
- (c) Não, basta o Catálogo de componentes (`/dev/componentes`).

**Resposta:**
A
## 3. Falta algum componente no inventário?
Veja `docs/02-COMPONENTES.md`. Nenhum projeto tem ainda:
- [X ] Gráficos (barras, linhas, pizza)
- [X ] Intervalo de datas ("de … até", com atalhos: hoje, 7 dias, mês)
- [X ] Exportar a lista para CSV/Excel
- [ X ] Select2, com multipla selecao, e um select2 dependente de outro. Exemplo Cidade estado. Seleciona Sc E RS, Aparecem as cidades desses estados. Sempre com limitacao nao adianta trazer 500 linhas, tras 10 ai conforve vai escrevendo vai filtrando. Pode ter um seed ou importacao do IBGE de estados e cidades. Ja com Horizon e Pulse instalado. A e backup do banco tbm.   
  COm isso teremos uam casca para iniciar.

E algum do inventário você **não** quer no base?

**Resposta:**

## 4. Manual de padrões
Para manutenção sem IA: um `docs/PADROES.md` curto, com receitas de "como fazer X":
- criar uma tela;
- criar uma permissão;
- criar um campo novo num cadastro;
- auditar um modelo;
- adicionar um componente;
- subir em produção.

Cada receita tem os arquivos a mexer, na ordem.

- (a) Sim. **(recomendado)**
- (b) Não.

**Resposta:**
Sim