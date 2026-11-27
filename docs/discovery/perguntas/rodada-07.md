# Rodada 07 — Central de notificações e push

**Já registrado (não é pergunta):** o demo-base é um **guia**, não um pacote como o Laravel Nova. É uma API organizada
em módulos e um front de admin pronto; depois pode vir um app ou um executável, porque tudo passa pela API. O projeto
novo copia e adapta, e pode mexer nos módulos da base à vontade. Isso entra no `ARQUITETURA.md` e no `CLAUDE.md` junto
com este bloco.

**O que o seadv2 já tem** (base para copiar): um módulo `Notifications` com:
- a ação `Notify`, um catálogo de tipos, regras por tipo e preferências por pessoa;
- entregas por canal (no sistema, e-mail, push, WhatsApp), com nova tentativa quando falha;
- horário de silêncio, prioridade e o sino com o contador;
- push pelo navegador (Web Push, pacote `minishlink/web-push`), que o rodaro também usa.

Responda no campo **Resposta:** e peça "avalie a rodada 07".

## 1. A central de notificações (dentro do sistema)
- (a) **Completa:** sino com o número de não lidas no topo/rodapé, tela "Notificações" (não lidas / todas, marcar como
  lida, marcar todas, abrir o registro ligado), e um **catálogo de tipos** declarado no código (como as permissões).
  **(recomendado)**
- (b) Só o sino com uma lista curta, sem tela própria.

**Resposta:**
A
## 2. Por quais canais uma notificação sai?
- (a) **No sistema** (sempre) + **e-mail** + **push**. WhatsApp fica para o projeto que precisar (o seadv2 tem pronto).
  **(recomendado)**
- (b) Só no sistema e push.
- (c) Os quatro, já com WhatsApp.

**Resposta:**
A
## 3. Quem escolhe os canais?
- (a) **Os dois:**
  - cada tipo vem com os canais padrão do código;
  - **cada pessoa** liga e desliga, por tipo, o e-mail e o push em "Meu perfil" → Notificações;
  - "no sistema" não se desliga. **(recomendado)**
- (b) Só o padrão do código; ninguém mexe.
- (c) Também uma tela de **regras por tipo** para o super administrador (ligar/desligar um tipo para todos, mudar os
  canais), como no seadv2.

**Resposta:**
A
## 4. Como o push funciona?
- (a) **Web Push** (navegador, celular com o site "instalado", sem custo, chaves VAPID), por trás de uma **porta**
  `PushSender`. Um app nativo ou executável no futuro liga outro adaptador (Firebase, por exemplo) sem mexer no resto.
  **(recomendado)**
- (b) Firebase (FCM) já agora, pensando no app.
- (c) Os dois já agora.

**Resposta:**
A
## 5. O sino atualiza como?
- (a) **Consulta a cada 30 s** (e na hora em que a aba volta a ficar ativa). Simples, sem mais um serviço. O push já
  avisa na hora quem permitiu. **(recomendado)**
- (b) **Tempo real** com Laravel Reverb (websocket): aparece no mesmo segundo, mas é mais um container no dev e na
  produção.

**Resposta:**
A
## 6. O portal do cliente também recebe?
- (a) **Sim:** o cliente tem o mesmo sino, a mesma tela e o push. As telas vêm do `@demo-base/auth`, as mesmas dos dois
  apps. **(recomendado)**
- (b) Só a equipe.

**Resposta:**
A
## 7. Quais notificações já vêm prontas, como exemplo?
Marque as que quiser (pode ser mais de uma):
- (a) **Segurança:** "um aparelho novo entrou na sua conta" (hoje é só e-mail) e "sessão encerrada pelo administrador".
- (b) **Plataforma, para os super administradores:** backup falhou, fila parada, tarefa com erro.
- (c) **Exemplo Contatos:** "um contato foi atribuído a você" ou "contato criado", para mostrar o jeito de criar um tipo
  novo (sai com o `make remove-example`).
- (d) Um botão **"Enviar notificação de teste"** em "Meu perfil", para conferir o push no aparelho.

**Recomendado: todas.**

**Resposta:**
A, B e D
## 8. Horário de silêncio e prioridade (o seadv2 tem)?
- (a) **Fica para o projeto que precisar.** Na casca, tudo sai na hora. **(recomendado: mais simples de ler e copiar)**
- (b) Já trazer: e-mail e push esperam o horário comercial, menos o que for "crítico".

**Resposta:**
B
## 9. Por quanto tempo guardar?
- (a) As **lidas por 90 dias**, as não lidas até serem lidas (a limpeza diária apaga). Configurável no `.env`.
  **(recomendado)**
- (b) Para sempre.

**Resposta:**
A
## 10. Quando?
- (a) **Bloco 15 agora**, com ADR, receitas ("criar um tipo de notificação", "mandar uma notificação"), testes e o
  `make docs-bundle` de novo. **(recomendado)**
- (b) Depois.

**Resposta:**
A
---
**Avaliada em 2026-11-26** → ADR-029 (bloco 15).
