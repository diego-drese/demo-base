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
