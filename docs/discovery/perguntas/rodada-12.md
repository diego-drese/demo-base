# Rodada 12 — Ativar e desativar módulos por projeto

**O que já está decidido (pedido do Diego, 2026-12-10):**
- **O demo-base é o começo de todos os projetos.** Os módulos vão sendo **liberados para o cliente aos poucos**, conforme
  a entrega. Entregar tudo de uma vez confunde o cliente e passa a impressão de que pagou muito por algo entregue
  rápido.
- **Cada módulo diz se pode ser desativado.** Se puder, ele é ativado ou desativado **numa configuração do sistema**.

**O que existe hoje:**
- **Os módulos ficam em `config/modules.php`** (ADR-016): System, Identity, Audit, Notifications, Territory, Terms e
  Example.
  - Tirar a linha "desliga" o módulo, mas exige mexer no código e fazer deploy.
  - Também some tudo do módulo: as migrations, as rotas e os ouvintes de eventos.
- **Cada módulo já declara as suas partes:**
  - o menu e as permissões vêm dele (ADR-031);
  - as rotas ficam em `routes/modules/<modulo>.php`;
  - as telas Resource ficam em `app/Http/Panel/Resources/<Modulo>`.
- **O menu e as permissões já vêm da API.** Esconder um módulo no menu, na tela Perfis e na ajuda não precisa de nada
  no front.

Responda no campo **Resposta:** e peça "avalie a rodada 12".

## 1. Onde se ativa e desativa
- (a) **Tela Plataforma → Módulos, só para o super administrador:**
  - cada módulo aparece com uma chave liga/desliga e "Liberado em";
  - a escolha fica no banco, com cache no Redis (ADR-035) e registro na auditoria;
  - o administrador do cliente nunca vê essa tela.
  - **(recomendado: você libera na hora da entrega, sem deploy)**
- (b) **No `.env` / arquivo de configuração** de cada instalação (`MODULES_ENABLED=...`): muda com deploy.
- (c) Os dois: o arquivo diz o que **pode** existir naquela instalação, e a tela liga e desliga dentro disso.

**Resposta:**
A
## 2. Quem pode ser desativado
- (a) **O próprio módulo declara** (`canBeDisabled()`, por padrão `true`). Na casca:
  - **nunca desativam:** System (Plataforma, Aparência) e Identity (login, usuários, perfis). Sem eles o sistema não
    abre;
  - **podem desativar:** Audit (a tela Auditoria), Notifications, Territory, Terms e Example.
  - **(recomendado)**
- (b) Igual à (a), mas **a Auditoria também nunca desativa**. O registro continua sempre; a dúvida é só a tela.
- (c) Todo módulo pode ser desativado, menos System.

**Resposta:**
A
## 3. O que acontece com um módulo desativado
- (a) **Some para quem usa, mas os dados ficam:**
  - o menu, as telas e a ajuda somem;
  - as rotas respondem 404, como se não existissem;
  - as permissões do módulo somem da tela Perfis;
  - os ouvintes de eventos, as tarefas agendadas e os avisos dele param;
  - **as tabelas e os dados continuam** (as migrations rodam sempre). Reativar volta tudo como estava.
  - **(recomendado: desativar nunca perde nada)**
- (b) Igual à (a), mas **as rotas continuam funcionando** (só esconde no menu).
- (c) Desativar também **apaga as tabelas**.

**Resposta:**
A
## 4. Um módulo novo, criado com `make module`
- (a) **Nasce desativado** em toda instalação. Você liga quando for entregar.
  - No dev e nos testes, os módulos estão sempre ligados, para você poder construir e testar.
  - **(recomendado: nada aparece para o cliente antes da hora)**
- (b) Nasce ativado; você desliga se não quiser entregar ainda.

**Resposta:**
A
## 5. Módulo que depende de outro
Exemplo: um módulo "Vendas" que avisa pelo sino precisa do Notifications.
- (a) **O módulo declara de quem depende** (`requires(): [NotificationsModule::class]`):
  - não dá para ligar Vendas com o Notifications desligado;
  - não dá para desligar o Notifications com Vendas ligado;
  - a tela diz o motivo.
  - **(recomendado)**
- (b) Sem dependências: cada um se vira (o código confere se o outro está ligado).

**Resposta:**
A
## 6. O tamanho da chave: módulo inteiro ou parte dele
- (a) **Só o módulo inteiro**, por enquanto.
  - Se precisar liberar uma parte depois (por exemplo, o portal do cliente ou o push), a mesma tela ganha "recursos"
    dentro do módulo.
  - **(recomendado: começa simples)**
- (b) Desde já, módulo **e** recursos dentro dele: cada módulo declara as suas partes, e cada uma tem a sua chave.

**Resposta:**
A
## 7. O que o cliente vê de um módulo desligado
- (a) **Nada:** nem menu, nem "em breve", nem cadeado. Para o cliente, o módulo não existe.
  - **(recomendado: é o que você pediu, não mostrar tudo de uma vez)**
- (b) Um item **"Em breve"** no menu, sem abrir, para criar expectativa.

**Resposta:**
A
## 8. O front (telas Vue que não são Resource)
- (a) **O `/auth/me` devolve os módulos ligados**, e cada rota Vue diz de que módulo é (`meta: { module: 'audit' }`).
  - Rota de módulo desligado vai para a página "não encontrada".
  - O menu já vem filtrado da API.
  - **(recomendado)**
- (b) Só o menu esconde. Quem digitar o endereço vê a tela, mas a API responde 404.

**Resposta:**
A

---
**Avaliada em 2026-12-10** → ADR-037 (bloco 22). Todas as respostas A.
