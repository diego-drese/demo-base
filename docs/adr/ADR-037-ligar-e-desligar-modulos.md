# ADR-037 — Ligar e desligar módulos: o cliente vê só o que já foi entregue

**Status:** ACEITA · **Data:** 2026-12-10 · **Origem:** rodada 12 (todas as respostas A).

## O pedido
- O demo-base é o começo de todos os projetos, e os módulos são **liberados para o cliente aos poucos**, conforme a
  entrega. Entregar tudo de uma vez confunde o cliente e passa a impressão de que pagou muito por algo entregue rápido.
- Cada módulo diz se pode ser desligado; se pode, liga e desliga numa configuração do sistema.

## Como é
- **Plataforma → Módulos**, só para o super administrador (rodada 12, Q1):
  - cada módulo com a situação, de quem depende, "Liberado em" e o botão Ligar/Desligar;
  - vale na hora, sem deploy;
  - a escolha fica na tabela `module_states`, com cache no Redis (grupo `modulos`);
  - cada troca vai para a auditoria (`system.module_enabled` / `system.module_disabled`);
  - API: `GET /system/modules` e `PUT /system/modules/{nome}` (`{enabled}`).
- **O módulo declara** (`App\Support\Modules\Module`):

| Método | Para quê | Padrão |
|---|---|---|
| `label()` / `description()` | o que a tela mostra | o nome / vazio |
| `canBeDisabled()` | pode desligar? (Q2) | `true`; System e Identity dizem `false` |
| `enabledByDefault()` | ligado enquanto ninguém mexeu (Q4) | `false`; os módulos da casca dizem `true` |
| `requires()` | de quem depende, pelo nome (Q5) | nenhum; Example depende de Territory |
| `whenDisabled()` | portas que não fazem nada, para quem usa o módulo desligado | nenhuma |

- **Ligado de verdade (`ModuleSwitch::enabled`)** quando:
  - o módulo não pode ser desligado; ou
  - a chave dele está ligada **e** tudo de que ele depende também está.
- **Módulo novo nasce desligado** no servidor do cliente (Q4). No dev (`APP_ENV=local`) e nos testes, nasce ligado.
- **Dependências (Q5):** não liga sem os módulos de que depende; não desliga com um ligado que depende dele. A tela
  diz o motivo ("Desligue antes: Exemplo (Contatos)").
- **O módulo inteiro (Q6):** a chave é por módulo. Se precisar liberar uma parte depois, a mesma tela ganha "recursos".

## O que some com o módulo desligado (Q3, Q7, Q8)
O cliente não vê nada: nem menu, nem "em breve", nem cadeado.

| Parte | Como some |
|---|---|
| Rotas `routes/modules/<modulo>.php` | middleware `module:<Nome>` → 404 |
| Telas Resource (`Resources/<Modulo>/`) | `Resource::module()` pela pasta; a API não acha a tela (404), nem a ajuda |
| Fontes do select2 | `OptionSource::module()` (estados e cidades → Territory) → 404 |
| Menu | `menu_items.module`, gravado pelo `permissions:sync`; o `MenuTree` pula |
| Permissões | `permissions.module`; somem da tela Perfis (o perfil **não perde** a permissão) |
| Ajuda | telas Resource sozinhas; telas Vue e páginas do manual em `config/help.php` → `modules` |
| Ouvintes de eventos | conferem na hora do evento; o ouvinte em fila continua indo para a fila |
| Portas | `whenDisabled()`: Notifications → `SilentNotifier` (ninguém é avisado), Terms → `NoPendingTerms` (ninguém é barrado) |
| Front | `/auth/me` manda `modules` (os slugs ligados); `meta.module` na rota Vue → "não encontrada"; o sino some |

- **As tabelas e os dados ficam:** as migrations rodam sempre. Ligar de novo volta tudo como estava.
- **Página inicial:** a lista de "página inicial" do usuário não oferece tela de módulo desligado.
- Ligar ou desligar limpa todo o cache da aplicação: o menu e o catálogo foram montados no estado antigo.

## Módulos da casca
| Módulo | Na tela | Desliga? | Desligado |
|---|---|---|---|
| System | Sistema | nunca | — |
| Identity | Acesso | nunca | — |
| Audit | Auditoria | sim | some a tela; **o registro continua** (é do `Shared`) |
| Notifications | Notificações | sim | sino, e-mail e push param para todos, inclusive os alertas da plataforma |
| Territory | Estados e cidades | sim (depois do Example) | os campos de estado e cidade não buscam |
| Terms | Termos e políticas | sim | ninguém precisa aceitar; documentos e aceites ficam |
| Example | Exemplo (Contatos) | sim | depende de Territory |

## Defeito corrigido junto
O `ModuleRegistry` e o `ModulesServiceProvider` ligavam os ouvintes de cada módulo **duas vezes** (ex.: o alerta de job
que falhou saía em dobro). Agora só o provider liga.

## Testes
- `ModulesTest`:
  - só o super administrador;
  - System e Identity não desligam;
  - desligado some (menu, tela, rotas, ajuda, catálogo, `/auth/me`) e volta, sem perder a permissão do perfil;
  - dependências;
  - Notifications e Terms desligados;
  - módulo novo desligado em produção;
  - cada ouvinte uma vez só.
- `auth.test.ts`: a rota de módulo desligado é "não encontrada".
- `system.test.ts`: a tela Módulos.
