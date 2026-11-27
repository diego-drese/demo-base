# ADR-029 — Central de notificações e push

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, rodada 07. Base: módulo `Notifications` do seadv2
(simplificado) e o Web Push do seadv2 e do rodaro.

## O demo-base é um guia
Registrado na mesma rodada: o demo-base é um **guia**, não um pacote como o Laravel Nova.
- É uma API organizada em módulos e um front de admin pronto; depois pode vir um app ou um executável, porque tudo
  passa pela API.
- O projeto novo copia e adapta, e pode mexer nos módulos da base à vontade.

## Respostas da rodada 07
1. **(a) Central completa:** sino com o número de não lidas, tela "Notificações", catálogo de tipos no código.
2. **(a) Canais:** no sistema (sempre), e-mail e push. O WhatsApp fica para o projeto que precisar (o seadv2 tem).
3. **(a) Quem escolhe os canais:** cada tipo vem com os canais padrão do código; cada pessoa liga e desliga o e-mail e
   o push, por tipo, em "Meu perfil". "No sistema" não se desliga.
4. **(a) Push:** Web Push (VAPID) atrás da porta `PushSender`. Um app nativo ou executável liga outro adaptador.
5. **(a) Sino:** consulta a cada 30 s e quando a aba volta a ficar ativa.
6. **(a) Portal:** o cliente também recebe, com as mesmas telas (`@demo-base/auth`).
7. **Prontas:**
   - **(a) segurança:** aparelho novo (antes era só um e-mail) e sessões encerradas pelo administrador;
   - **(b) plataforma, para os super administradores:** backup falhou, fila parou, tarefa falhou;
   - **(d) o botão "Enviar teste"** em "Meu perfil".
8. **(b) Horário comercial:** e-mail e push do que não é crítico esperam o horário (padrão: segunda a sexta, das 8h às
   18h). O crítico sai na hora; o sino é sempre na hora.
9. **(a) Guardar:** as lidas por 90 dias; as não lidas, até serem lidas.
10. **(a) Bloco 15.**

## Como é
- **Módulo `Notifications`:**
  - tabelas `notifications`, `notification_deliveries`, `notification_preferences` e `push_subscriptions`;
  - quem recebe é guardado como tipo + id, sem chave estrangeira.
- **Portas:**
  - `Notifier`: qualquer módulo manda uma notificação.
  - `Recipient`: a equipe e o cliente do portal implementam.
  - `PushSender`: o push.
  - `Identity\Ports\People`: os super administradores.
- **Tipos:** em `config/notifications.php`, cada um com rótulo, grupo, canais padrão, se é crítico e quem pode receber
  (`user`, `portal_user`, `superadmin`).
- **Entrega:** o `DispatchDeliveries` roda pela fila logo depois de notificar e pelo agendador a cada minuto
  (`notifications:send`). Assim, sino, e-mail e push chegam até com a fila parada.
  - É o worker das notificações: manda o e-mail direto, e é a exceção do `MailIsQueuedTest`.
  - Três tentativas (5 e 10 minutos entre elas).
  - O aparelho que desistiu do push sai da lista.
- **Alertas da plataforma:** ouvintes dos eventos do backup e do `JobFailed`, mais o `notifications:platform-check` a
  cada 5 minutos (fila parada).
  - O mesmo alerta não se repete no intervalo.
  - Os e-mails de falha do pacote de backup foram desligados: o alerta substitui.
- **Os `listeners()` dos módulos** passaram a ser ligados de verdade pelo `ModulesServiceProvider`. Antes estavam
  declarados, mas sem efeito.
- **Push:** `make artisan c="notifications:vapid"` gera as chaves para o `.env`. Sem elas o push fica desligado, e o
  sino e o e-mail continuam.
  - O `public/service-worker.js` de cada app mostra a notificação e abre o endereço dela.
