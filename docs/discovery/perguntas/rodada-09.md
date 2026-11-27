# Rodada 09 — Ícones nos menus, menus editáveis e permissões sem rota

**O que já está decidido (pedido do Diego, 2026-11-27):**
- **Ícones nos menus**, como no rodaro.
- **O ícone vem do código, junto com a tela**, e o menu o pega sozinho.
- **Dá para editar os menus**, na parte de permissões do sistema.
- **O sync continua como é:** cria o que é novo e desabilita a permissão cuja rota ou tela sumiu.
- **Permissão sem rota** (ex.: "atualizar o preço de um produto") usa o mesmo cadastro.
- **Cada rota e cada permissão é única.**

**O que já existe hoje** (para não reinventar):
- O `permissions:sync` roda sozinho depois de cada `make migrate` e lê três fontes:
  - rotas com `->permission(...)`;
  - telas Resource;
  - `config/permissions.php`, para a permissão sem rota.
- A permissão que sumiu do código fica **órfã** (desabilitada): some da tela de Perfis, mas continua no perfil, caso
  volte.
- O menu é uma lista fixa no front (`apps/web/src/nav.ts`), sem ícones.

**O que vimos nos outros projetos:**
- **rodaro:**
  - um ícone por área do menu (`icon: 'truck'`);
  - os ícones são desenhos SVG dentro do próprio componente do menu (`AppShell.vue`), sem biblioteca.
- **sulradio** (`packages/oka6/admin`):
  - o `Oka6:AdminRoutes` lê as rotas e cria um "resource" por nome de rota, com nome, ícone, menu e pai;
  - depois, nome, ícone, menu e ordem se editam na tela;
  - **o defeito que você apontou:** o sync só cria. Se a rota muda no código (outro nome, outro ícone), o cadastro não
    acompanha.

Responda no campo **Resposta:** e peça "avalie a rodada 09".

## 1. De onde vêm os ícones?
- (a) **Um conjunto próprio** de uns 40 ícones em `@demo-base/ui` (`UiIcon name="truck"`), em SVG de traço fino, como no
  rodaro. Não entra biblioteca, e o projeto acrescenta ícones no mesmo arquivo.
  **(recomendado: leve, sem dependência, combina com o tema)**
- (b) A biblioteca Lucide (mais de 1.000 ícones, `lucide-vue-next`): pesa mais e é mais uma dependência.

**Resposta:**
A
## 2. Onde o ícone aparece?
- (a) **Em cada grupo do menu** ("Cadastros", "Administração"…) **e em cada item**. Com o menu recolhido (celular, tela
  estreita), fica só o ícone. **(recomendado)**
- (b) Só nos grupos, como no rodaro.

**Resposta:**
A
## 3. De onde o menu é montado?
- (a) **Do código, e a API manda o menu pronto:**
  - cada tela declara o grupo, o ícone e a ordem: o Resource na API, e as telas Vue numa lista `menu` do módulo;
  - o `permissions:sync` monta o catálogo do menu junto com o das permissões;
  - o app pede `GET /me/menu` e recebe só o que a pessoa pode ver;
  - um app de Windows no futuro recebe o mesmo menu.
  - **(recomendado: "pegar automaticamente", API-first)**
- (b) Continua no `nav.ts` do front, só acrescentando o ícone em cada item.

**Resposta:**
A
## 4. Como a edição convive com o código (o defeito do sulradio)?
- (a) **O código manda no padrão; a tela guarda só o que foi mudado:**
  - o sync **sempre atualiza** o que vem do código (nome, grupo, ícone, ordem);
  - quem edita na tela grava uma **troca por cima** (ex.: outro ícone, outro nome, escondido);
  - se mudar o ícone no código, o menu muda, a menos que alguém tenha trocado aquele item na tela;
  - um botão "voltar ao padrão do código" desfaz a troca.
  - **(recomendado: resolve o "ajustar a rota não atualiza os complementos")**
- (b) Como no sulradio: o sync só cria, e depois vale o que está no banco.

**Resposta:**
A
## 5. O que se edita na tela, e quem edita?
- (a) **Super administrador, em Plataforma → Menus e permissões:**
  - **menu:** nome, ícone (escolhido numa grade de ícones), grupo, ordem e "escondido";
  - **permissões:** o nome e o grupo como aparecem em Perfis;
  - a chave técnica (`products.update_price`) não se edita.
  - **(recomendado)**
- (b) Também o Administrador do cliente.

**Resposta:**
A
## 6. Permissão sem rota (ex.: atualizar o preço de um produto)
O código precisa conferir a permissão em algum lugar (`$user->can('products.update_price')`); só cadastrar na tela não
faria nada.
- (a) **Declarada no código, no módulo dono:**
  - `ProductsModule::permissions()` devolve `['products.update_price' => ['Produtos', 'Atualizar o preço']]`;
  - o sync a cadastra junto com as das rotas;
  - se sair do código, fica órfã como as outras;
  - o `config/permissions.php` fica para o que não é de módulo nenhum.
  - **(recomendado: cada módulo carrega as suas permissões; ao copiar um módulo para outro projeto, elas vão junto)**
- (b) Só no `config/permissions.php`, como hoje.
- (c) Também criar na tela, sem código (só faz sentido se algum código já conferir aquele nome).

**Resposta:**
A
## 7. Unicidade
- (a) **Um teste barra:**
  - a mesma permissão declarada duas vezes com nome ou grupo diferentes;
  - duas telas no mesmo endereço;
  - duas rotas com o mesmo nome.
  - O sync também recusa e diz onde está o conflito. **(recomendado)**
- (b) Vale a primeira declaração, como hoje (sem aviso).

**Resposta:**
A
## 8. Permissão órfã (a rota ou tela sumiu)
- (a) **Como hoje:**
  - fica desabilitada: some de Perfis (como a rota ou tela sumiu, não há mais o que liberar);
  - continua guardada no perfil;
  - se o código voltar, volta sozinha.
  - A tela mostra as órfãs numa aba, com "apagar de vez". **(recomendado)**
- (b) Apagar na hora, e tirar dos perfis.

**Resposta:**
A
## 9. O portal também?
- (a) **Sim:** o menu do portal vem do mesmo jeito (`GET /portal/me/menu`), com ícones. O cliente não tem perfis, então
  lá não há permissões, só o menu. **(recomendado)**
- (b) Só o app da equipe.

**Resposta:**
  A
## 10. Quando?
- (a) **Bloco 17 agora**, com ADR, receitas ("pôr uma tela no menu", "criar uma permissão sem rota"), testes e o `make
  docs-bundle`. **(recomendado)**
- (b) Depois.

**Resposta:**
A
---
**Avaliada em 2026-11-27** → ADR-031 (bloco 17).
