# ADR-028 — Aparência: tema da instalação, modo escuro e tema de cada pessoa

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, rodada 06. Base: "Tema e identidade" do seadv2 e
"Aparência" do rodaro (com o escuro e a escolha por pessoa).

## Respostas da rodada 06
1. **(a)** Tela de tema no modelo do rodaro: nome, cores do claro **e** do escuro, temas prontos, prévia ao vivo,
   contraste checado, logo e ícone.
2. **"B, mas só super admin, já vem alguns temas, pode gerar uns 10 temas."**
   - Leitura: a tela fica no menu do sistema (**Administração → Aparência**), como no seadv2 e no rodaro, mas só o
     **super administrador** vê e usa (`system.panel`). Nem o Administrador do cliente mexe.
   - A casca já vem com **10 temas prontos**: Azul (padrão), Grafite, Verde, Petróleo, Índigo, Roxo, Rosa, Vinho,
     Terracota e Café. Cada um tem o claro e o escuro.
   - Para levar a tela para a área da plataforma, basta mover a linha do `nav.ts` para o `PLATFORM.nav`.
3. **(a)** Cada pessoa escolhe Automático / Claro / Escuro em "Meu perfil". A escolha é guardada nela e segue para
   outro aparelho.
4. **(a)** O portal e os e-mails usam o mesmo tema da instalação.
5. **(a)** Bloco 14, agora.

## Como é
- **Os tokens:** 16 cores (marca, fundos, textos, borda, botão, status), com os mesmos nomes do `packages/brand`.
  - Os componentes continuam só com cores semânticas, então trocar o tema recolore tudo.
- **Onde fica:** uma linha na tabela `appearance` (nome, tema escolhido, cores do claro e do escuro, logo, ícone).
  Sem linha valem os padrões: tema Azul e o `APP_NAME`.
  - É lida pelo cache, que se apaga ao salvar.
- **Contraste:** salvar confere os pares críticos (WCAG). Por exemplo, o texto do botão sobre o botão precisa de 4,5.
  - Tema ilegível é recusado com a mensagem do par que falhou.
  - Os 10 temas prontos passam, e há um teste que garante.
- **Como chega às telas:**
  - `GET /api/v1/brand` é público (sem login): nome, versão, endereço do CSS, logo, ícone.
  - `GET /api/v1/brand/tokens.css?v=` traz o claro em `:root`, o escuro em `[data-theme="dark"]` e o escuro no
    automático do aparelho.
  - O `loadBrand()` (`@demo-base/auth`) troca o CSS, o nome, a logo e o ícone nos dois apps, sem deploy.
  - Sem a API no ar, valem as cores do `packages/brand/tokens.css`, que também tem o escuro padrão.
- **E-mails:** a moldura usa o nome, a logo e as cores do tema claro, lidos na hora de montar o e-mail (pela fila,
  sem valor velho).
  - Os outros módulos sabem o nome pela porta `System\Ports\Branding`.
- **Logo e ícone:**
  - PNG, JPG ou WEBP até 2 MB, redesenhados pelo GD (só pixels; nada de SVG ou metadados) em webp;
  - a logo tem no máximo 800 px e o ícone 256 px;
  - ficam fora do público e são servidos pela API.
  - A logo substitui o "símbolo + nome" na moldura e na tela de entrar; o ícone vira o favicon.
- **Botão do tema no rodapé do menu** (pedido do Diego, como no rodaro): ao lado do "Sair", mostra o tema atual e
  alterna Automático → Claro → Escuro a cada clique, nos dois apps.
- **Tema de cada pessoa:** `users.theme` e `portal_users.theme` (auto, light, dark), em `PUT /me/preferences`.
  - O app guarda também no navegador. Um script no `index.html` aplica antes de desenhar, sem piscar.
  - A escolha não entra na auditoria.
- **Auditoria:** salvar a aparência e trocar logo ou ícone ficam registrados.

## Revisão de 2026-12-24: tema Ouro e temas refeitos (pedido do Luan)
- **O padrão passa a ser o Ouro** (preto quente com ouro no escuro, creme com grafite no claro), no lugar do Azul. São
  **11 temas** agora.
- **Os outros dez foram refeitos.** Antes, só a cor do botão e a de destaque mudavam, sobre o mesmo fundo
  azul-marinho, e o destaque vinha de outra família (azul com ciano, roxo com rosa). Agora cada tema traz o fundo, os
  cartões, as bordas e os textos na própria família de cor, e o destaque é um tom do botão. As chaves (`azul`,
  `verde`...) não mudaram: quem já tinha um tema salvo continua com as cores que salvou.
- **Acabamento** em `packages/brand/theme.css`, igual para todos os temas: luz da marca e malha de pontos no fundo,
  cartões com fio de luz e sombra, botão principal com brilho, marcador no item atual do menu.
- **A tela Aparência** mostra cada tema como uma amostra do claro e do escuro, e marca o que está em uso.
- **Gráficos** (`UiChart`): área em degradê, rosca em tons da cor principal com o total no meio, dica e grade no tema.
  O Início do exemplo ganhou a seção de gráficos nova.
- Está no branch `tema-ouro`, para o Diego revisar.
- **O escuro é o padrão** (pedido do Luan, mesma data): quem ainda não escolheu abre no escuro, no lugar do automático.
  O automático continua existindo para quem o escolher. Quem já tinha "auto" gravado continua com ele.
- **A marca sem logo enviada é desenhada pelo tema** (símbolo com a inicial + nome em texto), para se ler no claro e no
  escuro. A tela de entrar ganhou a marca no centro e o segundo caminho ("Receber um link por e-mail") como botão.
- **Gráficos, segunda passada** (mesma data): barras com a maior em destaque e o valor em cima, ranking com trilho,
  entrada em cascata e desenho só quando o gráfico entra na tela. Componente novo `UiHeatmap` (calendário de atividade,
  um quadrado por dia). O Painel de contatos do exemplo foi rediagramado numa grade de 12 colunas: quatro números,
  atividade e dias da semana em metades, e a curva por mês com a rosca e o ranking; o resumo da API ganhou `by_day`.
- **Fica em aberto:** uma logo enviada serve aos dois temas; logo de letras claras some no tema claro. Uma segunda logo
  para o tema escuro resolveria, e não foi feita.
