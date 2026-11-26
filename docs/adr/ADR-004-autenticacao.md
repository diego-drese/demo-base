# ADR-004 — Cookie para navegador, token para app nativo

**Status:** ACEITA (com OD-02 em aberto) · **Data:** 2026-11-26 · **Origem:** Diego, rodada 01 (pergunta 4).

- **Navegador (todos os fronts web):** sessão Sanctum por cookie + XSRF. Nenhum token no localStorage. É o `http.ts` atual.
- **Desktop/mobile (Tauri, app):** token Sanctum por dispositivo (`POST /api/v1/auth/token`), com nome do aparelho. Ele
  aparece na mesma lista "Meus dispositivos" e é revogável como uma sessão.
- As duas formas passam pelas mesmas regras: MFA (o token só nasce depois do MFA), usuário bloqueado, revogação e auditoria.
- O base entrega o endpoint de token e os testes dele, mas **não traz app desktop nem mobile**.
- Política de sessão (duração, renovação, aviso de dispositivo novo, "não fui eu") segue o ADR-071 do seadv2. A regra de
  senha está em aberto: OD-05.
