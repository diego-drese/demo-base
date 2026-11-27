# Rodada 08 — Central de termos e políticas

**O que já está decidido (pedido do Diego, 2026-11-26):**
- **Uma central de termos e políticas** que qualquer front usa quando precisar.
- **Versões imutáveis:** depois de publicada, uma versão não muda mais. Mudou o texto? Nasce uma versão nova.
- **Nova versão = novo aceite:** quem tinha aceitado a anterior precisa aceitar a nova no próximo acesso.
- **Cada front pode ter os seus:** os termos da equipe podem ser diferentes dos do portal.
- **Avisar quem aceitou a anterior:**
  - antes de publicar, a tela mostra **o total de impactados**;
  - quem publica escolhe os canais disponíveis (padrão: **e-mail e push**);
  - o aviso usa a central de notificações (bloco 15).
- **Tudo pela fila:** avisar milhares de pessoas e conferir aceites não trava a tela.

Responda no campo **Resposta:** e peça "avalie a rodada 08".

## 1. Quem cria e publica os termos?
- (a) **Super administrador**, em Plataforma → Termos e políticas. **(recomendado: termo é documento jurídico da
  instalação)**
- (b) Uma permissão de perfil (`terms.manage`), para o Administrador do cliente também poder.

**Resposta:**
A
## 2. Que documentos existem?
- (a) **Uma lista livre**: cada documento tem nome (ex.: "Termos de uso", "Política de privacidade", "Contrato do
  portal"), para qual front vale (equipe, portal ou os dois) e se o aceite é **obrigatório** ou só informativo.
  Já vêm cadastrados, como rascunho, "Termos de uso" e "Política de privacidade" para os dois fronts.
  **(recomendado)**
- (b) Só dois fixos: Termos de uso e Política de privacidade.

**Resposta:**
A
## 3. Como é o ciclo de uma versão?
- (a) **Rascunho → publicada:**
  - o rascunho é editável (editor de texto + "o que mudou");
  - publicar congela a versão e ela vale na hora.
  - **(recomendado)**
- (b) Igual, mas com **data de vigência**: publica hoje e passa a valer numa data marcada, com aviso antes.

**Resposta:**
A
## 4. Quem precisa aceitar?
- (a) **Todo mundo daquele front:** quem já aceitou uma versão anterior e também quem nunca aceitou (gente nova, ou
  documento novo). Sem aceitar, a pessoa não usa o sistema: depois do login, cai na tela do termo. **(recomendado)**
- (b) Só quem já tinha aceitado a anterior; gente nova aceita no primeiro acesso.

**Resposta:**
A
## 5. E quem recusa?
- (a) **"Não aceito" faz sair do sistema** (com uma frase dizendo que, sem aceitar, não dá para usar). No próximo login
  aparece de novo. **(recomendado)**
- (b) Não existe "não aceito": só o botão de aceitar.

**Resposta:**
A
## 6. O que fica guardado do aceite (prova)?
- (a) **Quem, qual versão, quando, de qual IP e aparelho.** Na ficha do documento, a lista de quem aceitou cada versão,
  com exportar (CSV/Excel). Nada se apaga. **(recomendado)**
- (b) Só quem e quando.

**Resposta:**
A
## 7. Página pública dos termos?
- (a) **Sim:** um endereço sem login com a versão em vigor de cada documento (ex.: `/termos/privacidade`), para pôr no
  rodapé, no app e no cadastro. As versões antigas também, para quem quiser comparar. **(recomendado)**
- (b) Não, só dentro do sistema.

**Resposta:**
A
## 8. O aviso aos impactados
- (a) **Na hora de publicar:**
  - a tela mostra o total ("1.248 pessoas aceitaram a versão anterior");
  - quem publica marca os canais disponíveis, com e-mail e push já marcados (o sino sempre vai);
  - o envio sai pela fila em lotes.
  - Depois dá para ver quantos já aceitaram a nova.
  - **(recomendado)**
- (b) Também permitir reenviar o aviso, mais tarde, só para quem ainda não aceitou.

**Resposta:**
A
## 9. Quando?
- (a) **Bloco 16 agora**, com ADR, receitas e testes. **(recomendado)**
- (b) Depois.

**Resposta:**
A
---
**Avaliada em 2026-11-26** → ADR-030 (bloco 16).
