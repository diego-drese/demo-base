# ADR-017 — Entrar e sair: senha, ou um link de uso único para todo o resto

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 4, no modelo do seadv2 (ADR-070 de lá).
Detalha os ADR-006 e ADR-008.

## Decisão
- **Dois jeitos de entrar:**
  - e-mail + senha;
  - um **link de uso único** por e-mail. O link resolve três coisas pelo mesmo caminho: o primeiro acesso de quem foi
    cadastrado, o "esqueci a senha" e o "entrar sem senha".
  - Não se usa o reset de senha do Laravel (`password_reset_tokens`): seria um segundo mecanismo para a mesma coisa.
- **Link:**
  - token de 64 caracteres; só o sha256 dele fica no banco (`login_links`);
  - vale 15 minutos (`ACCESS_LINK_MINUTES`), uma vez só, com consumo atômico (dois cliques ao mesmo tempo: só um entra);
  - polimórfico (`user_type`), para servir também ao cliente do portal no bloco 11.
- **Primeiro acesso:** a pessoa nasce sem senha (`password` nula). O link obriga a escolher uma; nos outros casos, a
  senha nova é opcional.
- **Nada revela quem existe:**
  - login errado, e-mail desconhecido, pessoa inativa ou sem senha recebem a mesma resposta ("E-mail ou senha incorretos.");
  - pedir link para um e-mail que não existe responde igual a um que existe.
- **Limites:**
  - login: 5 por minuto por e-mail + IP;
  - pedido de link: 5 por hora por e-mail e 10 por minuto por IP.
- **E-mail sempre pela fila** (Horizon). O `MailIsQueuedTest` barra `Mail::send` fora da fila e Mailable sem `ShouldQueue`.
- **Desativado sai na hora:** o middleware `EnsureUserIsActive` encerra a sessão na próxima requisição (401 com
  `code=session_ended`), e o app volta para Entrar com um aviso.
- **Primeiro Administrador:** `make admin-create EMAIL=...` cria a pessoa sem senha e manda o link de primeiro acesso, que
  vale 24 horas e também aparece no terminal. O perfil Administrador é ligado a ela no bloco 6.
- **O `User` mora no módulo `Identity`** (`app/Domain/Identity/Models/User`), como manda o ADR-016. O
  `App\Models` padrão do Laravel deixou de existir.
- **Traduções do Laravel em português** (`lang/pt_BR`, do seadv2): as mensagens de validação chegam prontas para a tela.

## Fica para depois
- MFA, sessões por dispositivo e o aviso de dispositivo novo com "Não fui eu": bloco 7.
- Registro na auditoria (login, falha, saída): bloco 8.
- Permissões em `/auth/me`: bloco 6 (hoje a lista vem vazia).
