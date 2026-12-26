# 02 — Componentes padrão

Pedido do Diego (rodada 04): "Ter os componentes que já fizemos nos projetos: múltipla busca, editor de texto, input de
moeda. Temos um padrão, senão cada projeto fica diferente, e se eu precisar dar manutenção sem um agente de IA saberei o padrão."

## Regras
- Tudo vem de `@demo-base/ui`: componentes começam com `Ui`, composables com `use`. Nenhuma tela cria o próprio botão,
  campo ou tabela.
- **Catálogo vivo:** `http://demo-base.localhost/dev/componentes` (só no ambiente de desenvolvimento) mostra cada componente
  funcionando, com o trecho para copiar.
- Cada componente tem um comentário de uma linha dizendo para que serve e testes em `packages/ui/src/components/*.test.ts`.
- O teste `apps/web/src/catalog.test.ts` falha se um componente exportado não estiver no Catálogo **e** nesta página.
- Só cores semânticas (`bg-surface`, `text-primary`, `bg-action`...), como no prospek. Trocar `packages/brand/tokens.css`
  recolore tudo.
- **Dinheiro sempre em centavos** (inteiro) entre a tela, a API e o banco. **Documentos (CPF, CNPJ, telefone, CEP) sempre só dígitos.**

## Formulário
| Componente | Para quê | Fonte |
|---|---|---|
| `UiField` | Rótulo + campo + erro do servidor. Também data (`type="date"`), data e hora (`type="datetime-local"`), e-mail, número. Com `mask` (`cpf`, `cnpj`, `cpf_cnpj`, `phone`, `cep`) mostra formatado, devolve só dígitos e avisa CPF/CNPJ inválido | seadv2 |
| `UiFormGroup` | Rótulo + erro + dica em volta de qualquer outro controle (select, moeda, editor). Entrega o `id` no slot | novo |
| `UiTextarea` | Texto longo sem formatação | prospek |
| `UiPasswordInput` | Senha com mostrar/ocultar, compatível com o gerenciador de senhas | allux |
| `UiMoneyInput` | **Moeda**: digita como app de banco ("123456" → 1.234,56), v-model em centavos, opção `signed` | rodaro + prospek |
| `UiSelect` | O "select2" para **lista curta** (filtra na tela): única ou `multiple` com etiquetas, dica na segunda linha, etiqueta colorida, teclado | rodaro |
| `UiSelect2` | **Busca no servidor**: única ou `multiple`, traz 10 por vez ("mostrando 10 de 5.570, continue digitando"), espera 250 ms entre teclas, **dependente** (`params`: estados → cidades; tirar o estado tira as cidades) | novo, sobre o `UiSelect` |
| `UiRichText` | **Editor de texto** (Tiptap): negrito, itálico, sublinhado, títulos, listas, citação, linha. O servidor limpa o HTML de novo | rodaro |
| `UiIcon` | **Ícone** de traço pelo nome (`home`, `truck`, `key`…). Lista em `packages/ui/src/icons.ts`; nome desconhecido mostra `list` | rodaro |
| `UiIconPicker` | **Escolher um ícone** numa grade com filtro (`Field::icon` no Resource) | demo-base |
| `UiRichContent` | **Mostra** um texto formatado que veio da API (ex.: um termo publicado), com a tipografia do editor. Só HTML já limpo pelo `SafeHtml` | demo-base |
| `UiDateRange` | Período "de … até" com atalhos (hoje, ontem, 7 dias, 30 dias, este mês, mês passado) | novo |
| `UiCheckboxGroups` | Vários itens marcados em grupos, com "marcar o grupo todo", contagem e busca (ex.: as permissões de um perfil) | novo |
| `UiAvatarUpload` | **Foto com recorte**: escolher, arrastar para enquadrar, zoom; entrega um arquivo quadrado (o servidor reduz de novo) | novo (ADR-005) |
| `UiDropzone` | Arquivos: arrastar e soltar, vários, progresso e erro por arquivo, limite de tamanho | seadv2 |

## Listagem
| Componente | Para quê | Fonte |
|---|---|---|
| `UiDataTable` | Tabela: valor por tipo de coluna (`money`, `date`, `datetime`, `boolean`, `badge`, `strong`, `muted`, `multiline`), segunda linha, link, linha clicável, seleção em lote, colunas ordenáveis | rodaro |
| `UiSortHeader` | Título de coluna ordenável (usado pelo `UiDataTable`) | seadv2 |
| `UiChips` | Filtro rápido em pílulas com contagem ("Todos 63 · Ativos 47") | seadv2 |
| `UiPagination` | "1–25 de 120", tamanho da página, anterior/próxima | seadv2 |
| `UiListLayout` | Lista na largura toda; o registro aberto entra num painel pela direita | seadv2 |
| `UiEmpty` | Estado vazio, com ação opcional | prospek |

## Estrutura e retorno
| Componente | Para quê | Fonte |
|---|---|---|
| `UiAppShell` | Moldura de quem está logado: menu lateral em grupos (item com `permission` some de quem não tem), cabeçalho no celular, pessoa e "Sair" no rodapé. Para a área da plataforma: `back` (botão de voltar no topo), `note` (onde a pessoa está) e `shortcuts` (atalhos no rodapé, ex.: "Plataforma"); `user-subtitle` (o perfil sob o nome), `theme` (o botão que alterna Automático/Claro/Escuro, emite `theme`) e `bell` (o sino com as não lidas) | seadv2 / rodaro |
| `UiPageHeader` | Título da tela, descrição, botões à direita | seadv2 |
| `UiCard` | Cartão com título, descrição e ações | seadv2 |
| `UiDrawer` | Painel lateral empilhável (Esc fecha o de cima) | seadv2 |
| `UiButton` | Botão. Com `action`, mostra carregando e bloqueia o segundo clique | seadv2 |
| `UiTextButton` | Ação em texto (links de lista), mesma regra do carregando | seadv2 |
| `UiConfirmButton` | Ação que pede "Tem certeza?" sem `alert()` | seadv2 |
| `UiBadge` | Etiqueta de situação colorida | seadv2 |
| `UiAlert` | Aviso em bloco (informação, sucesso, atenção, erro) | seadv2 |
| `UiSpinner` | Carregando | seadv2 |
| `UiToasts` | Onde aparecem os avisos rápidos de `useToasts()`. Fica uma vez no `App.vue` | allux |
| `UiAvatar` | Foto da pessoa ou a inicial | seadv2 |
| `UiAuditHistory` | **Histórico** de um registro: quem fez o quê e quando, antes → depois e detalhes (textos prontos da API) | seadv2 (`AuditHistory`/`AuditChanges`) |
| `UiBrandLogo` | Símbolo + nome do produto (nunca fixo na tela); com `image`, a logo enviada em Aparência | seadv2 / prospek |
| `UiStatCard` | Número que pede atenção, com link para a lista já filtrada; o tamanho do valor acompanha a largura do cartão (um valor em dinheiro não é cortado) | rodaro |
| `UiChart` | Gráfico (Chart.js): barras (também deitadas e empilhadas), linhas (área em degradê com uma série), pizza, rosca (tons da cor principal; `center` escreve o total no meio), com as cores do tema; barras com uma série destacam a maior (`highlight="none"` desliga) e, deitadas, viram ranking com trilho e valor; `money` para centavos | novo |
| `UiHeatmap` | Calendário de atividade no estilo do GitHub: uma coluna por semana, um quadrado por dia, mais forte quanto mais aconteceu; dica por dia e legenda | novo |

## Telas de lista/cadastro (padrão Resource)
| Componente | Para quê |
|---|---|
| `ResourceScreen` | A tela inteira de qualquer Resource da API: pílulas, busca, filtros, tabela, lote, Novo, exportar, ficha |
| `RecordDetail` | A ficha de um registro (seções, tabelas e ações), aberta à direita. Slot `extra` para acrescentar (ex.: histórico) |
| `ActionForm` | O formulário de uma ação, desenhado pelos campos que o servidor descreve |
| `FieldInput` | Um campo do servidor → o componente padrão certo (texto, máscara, moeda, select, select2, editor...) |
| `optionsSource(fonte)` | Liga um `UiSelect2` a `/api/v1/options/{fonte}` |

Normalmente não se usa nenhum deles direto: uma linha em `apps/web/src/screens.ts` já monta a tela (`docs/PADROES.md`).

## Composables
| Nome | Para quê | Fonte |
|---|---|---|
| `useForm` | Envio, carregando, erros 422 por campo (`form.error('campo')`), mensagem geral | seadv2 |
| `useResource` | GET com carregando/erro, recarregável | seadv2 |
| `useSort` | Ordenar uma lista que já está na tela | seadv2 |
| `useLocalPage` | Paginar uma lista que já está na tela | seadv2 |
| `useUrlQuery` | Filtros na URL (F5 e link compartilhado mantêm a tela) | prospek |
| `useToasts` | Avisos rápidos: `success`, `error`, `info`, `warning` | allux |
| `usePostalCode` / `lookupPostalCode` | CEP → endereço (ViaCEP, do navegador), com `stateId`/`cityId` prontos para as fontes `states`/`cities` | rodaro |

## Utilitários
`formatCents`, `centsToInput`, `toCents`, `typeMoney` (dinheiro) · `formatDate`, `formatDateTime`, `parseDate`, `isoDay`,
`configureLocale` (datas no fuso da instalação) · `applyMask`, `digits`, `isCpf`, `isCnpj`, `documentProblem` (documentos).

## Ficaram de fora, de propósito
- `UiMultiSelect` (seadv2) e `UiPicker` (prospek): o `UiSelect` com `multiple` e o `UiSelect2` fazem o mesmo. Ter dois
  jeitos de escolher vários itens é o que deixa os projetos diferentes.
- Componente próprio de data: o campo nativo (`UiField type="date"`) já resolve, e o celular mostra o seletor dele.
