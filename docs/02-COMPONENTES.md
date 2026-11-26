# 02 — Componentes padrão

Pedido do Diego (rodada 04): "Ter os componentes que já fizemos nos projetos: múltipla busca, editor de texto, input de
moeda. Temos um padrão, senão cada projeto fica diferente, e se eu precisar dar manutenção sem um agente de IA saberei o padrão."

Os componentes ficam em `packages/ui` e são usados por `apps/web` e `apps/portal`. Cada um tem:
- um comentário de uma linha dizendo para que serve;
- um teste Vitest;
- um exemplo na página **Catálogo de componentes** do `apps/web` (`/dev/componentes`, só em desenvolvimento).

Cores sempre semânticas (`bg-surface`, `text-primary`...), como no prospek (ADR-0002 de lá).

## Inventário: o que já existe e de onde vem
Levantado em 2026-11-26. Os de prefixo `Ui*` têm o mesmo nome em seadv2, prospek e rodaro. Para cada um, a fonte é a
versão mais completa.

### Formulário
| Componente | Para quê | Fonte |
|---|---|---|
| `UiField` | rótulo + campo + erro do servidor, acessível | seadv2 |
| `UiInput`, `UiTextarea` | texto | prospek (`UiTextarea`) |
| `UiPasswordInput` | senha com "mostrar" | allux (`PasswordInput`) |
| `UiMoneyInput` | **moeda**: digita "1.234,56", guarda centavos (inteiro), opção com sinal | rodaro (`FieldInput` tipo `money`) + prospek (`utils/money.ts`) |
| `UiSelect` | escolha única, com segunda linha (dica) | rodaro |
| `UiMultiSelect` | busca local em lista curta, com etiquetas (para lista longa, usar `UiSelect2`) | seadv2 |
| `UiPicker` | busca remota de um registro digitando (ex.: pessoa) | prospek (`RecordPicker`), genérico |
| `UiRichText` | **editor de texto** (Tiptap: negrito, itálico, sublinhado, títulos, listas, citação), limpo de novo no servidor (`SafeHtml`) | rodaro (`UiRichText`) |
| `UiDate`, `UiDateTime` | data e data/hora | rodaro (`FieldInput`) |
| `UiDropzone` | arquivos: arrastar e soltar | seadv2 |
| `UiAvatarUpload` | foto com recorte | seadv2 (`/me/avatar`) + rodaro (`UserAvatar`) |
| Máscaras | CPF, CNPJ, telefone, CEP (`usePostalCode` busca o endereço) | rodaro (`usePostalCode`) |

### Listagem
| Componente | Para quê | Fonte |
|---|---|---|
| `UiListLayout` | esqueleto da tela de lista: título, filtros, tabela, rodapé | seadv2 |
| `UiDataTable` | tabela com colunas, seleção e célula por tipo | rodaro (`resource/DataTable`, `CellValue`) + allux |
| `UiSortHeader` + `useSort` | coluna ordenável | seadv2 |
| `UiChips` | filtro rápido com contagem ("Todas 328 · Ativas 219") | seadv2 |
| `UiPagination` | "1–25 de 120", tamanho da página, anterior/próxima | seadv2 |
| `useUrlQuery` | filtros na URL: sobrevivem ao F5 e podem ser compartilhados | prospek (+ `useQueryFilters` do rodaro) |
| `UiEmpty` | estado vazio | prospek |

### Estrutura e retorno
| Componente | Para quê | Fonte |
|---|---|---|
| `AppShell`, `PageHeader` | menu lateral por permissão, cabeçalho da página | seadv2 / rodaro |
| `UiDrawer` | painel lateral empilhável (Esc fecha o de cima) | seadv2 |
| `UiConfirmButton` | botão que pede confirmação sem `alert()` | seadv2 |
| `UiButton`, `UiTextButton`, `UiBadge`, `UiCard`, `UiAlert`, `UiSpinner`, `UiStatCard` | básicos | seadv2 / rodaro |
| `UiToasts` | avisos rápidos ("Salvo") | allux |
| `UiAvatar` | foto ou inicial | seadv2 |
| `BrandLogo` | logo do tema | seadv2 / prospek |
| `AuditHistory`, `AuditChanges` | histórico do registro, antes → depois | seadv2 |

### Composables
| Nome | Para quê | Fonte |
|---|---|---|
| `useForm` | envio, carregando, erros 422 por campo | seadv2 |
| `useResource` | GET com carregando/erro, recarregável | seadv2 |
| `useLocalPage` | paginação local | seadv2 |

### Novos (ADR-012), sem fonte pronta
| Componente | Para quê | Base |
|---|---|---|
| `UiSelect2` | escolha única ou múltipla, **busca no servidor com limite de 10**, dependente de outro campo (estados → cidades) | `UiMultiSelect` do seadv2 (modo remoto) |
| `UiChart` | barras, linhas, pizza/rosca com as cores do tema | Chart.js + vue-chartjs |
| `UiDateRange` | "de … até" com atalhos, na URL | novo |
| Exportar | CSV (BOM, `;`) e XLSX (openspout) do que está filtrado | `CsvExport` do seadv2 |
