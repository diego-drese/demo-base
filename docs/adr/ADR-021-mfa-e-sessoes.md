# ADR-021 — Verificação em duas etapas e sessões por aparelho

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 7, no modelo do seadv2 (ADR-071 de lá),
simplificado. Detalha os ADR-017 e ADR-019.

## Verificação em duas etapas (MFA)
- Código do aplicativo autenticador (TOTP: Google Authenticator, Microsoft Authenticator, 1Password...).
  - O segredo fica cifrado com a `APP_KEY`.
  - São 8 códigos de recuperação de uso único, guardados só como hash e mostrados uma vez.
- **Obrigatória** para o super administrador, para quem tem um perfil com "exige MFA" e (desde 2026-11-26, pedido do
  Diego) para a pessoa marcada com "Exige verificação em duas etapas" na tela Usuários. Para o super administrador a
  opção nem aparece: é sempre obrigatória. **Opcional** para os outros, em
  "Meu perfil". Quem é obrigado não consegue desligar.
- **Sem passar pelo código, nada funciona.** O middleware `EnsureMfaCompleted` responde 403:
  - `mfa_setup_required`, para quem é obrigado e ainda não configurou;
  - `mfa_required`, para quem já configurou.
  - Ficam liberados só "quem sou eu", sair e as rotas do próprio MFA. O app leva para `/verificacao`.
- **Super administrador no primeiro acesso:** link → senha → configurar o MFA → guardar os códigos → entra.
- **Perdeu o celular e os códigos:** na tela de Usuários, a ação "Zerar MFA", só para super administrador (habilidade
  `system.panel`). A pessoa sai de todos os aparelhos e configura de novo.

## Sessões por aparelho
- Cada login abre uma sessão de aparelho (`device_sessions`), reconhecido por um cookie próprio, que dura mais que
  qualquer sessão.
- **Duração única** `SESSION_DAYS`, padrão 30. O `SESSION_LIFETIME` do Laravel cobre esse prazo; quem encerra antes é a
  sessão do aparelho.
  - Mais simples que o seadv2: lá cada pessoa escolhe 30/90/180 dias e renova antes de vencer. Isso fica para o projeto
    que precisar.
- O middleware `EnforceDeviceSession` desloga na hora (401 `session_ended`) quem tem a sessão vencida ou encerrada.
- **Quem encerra:**
  - a própria pessoa, em "Meu perfil": um aparelho ou "os outros";
  - o administrador, com a ação "Encerrar sessões" na tela de Usuários;
  - a troca de senha encerra os outros aparelhos;
  - desativar a pessoa encerra todos.
- **Aparelho novo** para quem já tinha entrado de outro: e-mail com o botão "Não fui eu", um link de uso único que vale
  7 dias e funciona sem login. Ele encerra aquela sessão e avisa os super administradores e os Administradores.

## Meu perfil (`/perfil`)
- Nome e foto: a foto vem do `UiAvatarUpload`, que recorta no navegador; o servidor confere e reduz de novo.
- Senha: pede a atual; a nova segue a regra.
- Verificação em duas etapas: ligar, trocar de celular, desligar (se não for obrigatória).
- Aparelhos com sessão aberta.
- E-mail, perfil e situação só o administrador muda.
