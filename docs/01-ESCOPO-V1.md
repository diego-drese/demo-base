# 01 — Escopo da v1 (a casca) — FECHADO

Decisões: ADR-009 a ADR-012. Referência de funcionalidade: `oka6/admin` do sulradio. Referência de código: seadv2,
rodaro e prospek. Instalação de **um cliente só**. Dois apps: `apps/web` (equipe) e `apps/portal` (cliente).
A ordem abaixo é a de construção. Cada bloco termina com:
- testes (PHPUnit em MySQL + Vitest);
- a receita em `docs/PADROES.md`;
- funcionando no `make up`.

## 1. Esqueleto — FEITO (2026-11-26)
- Monorepo pnpm, Docker (api, worker, scheduler, mysql 8.4, redis, mailpit).
- Makefile: `setup`, `up`, `proxy`, `test`, `lint`, `admin-create`, `new-project`, `docs-bundle` (e `remove-example` no bloco 12).
- `apps/api`: Laravel 13 / PHP 8.4, `/api/v1`, módulos em `app/Domain/<Dominio>`, rotas por módulo, Horizon e Pulse.
- `packages/api-client` (o `http.ts`), `packages/ui`, `packages/brand`.
- CI no GitHub (homolog → main), só testes: sem imagens no Docker Hub (ADR-013). Proteção das branches.
- `make new-project` e `make docs-bundle` (ADR-013).
- NPM local: endereços `*.localhost` no lugar de portas, cadastrados por `make proxy` (ADR-014).

## 2. Componentes e Catálogo — FEITO (2026-11-26)
- Os componentes e composables do `@demo-base/ui` (`docs/02-COMPONENTES.md`), com `UiSelect2`, `UiChart` e `UiDateRange` (ADR-012).
- Catálogo em `/dev/componentes` e o teste que cobra exemplo + documentação de todo componente.
- Os que dependiam da API chegaram depois: foto com recorte (7), histórico da auditoria (8), exportar (3).

## 3. Resource e domínios — FEITO (2026-11-26)
- `Resource`, `Field`, `Filter`, `Action`, `Outcome` na API.
- Cadastro pronto (Novo/Editar/Excluir), filtros visíveis, ordenação, fontes de opções e exportar CSV/XLSX (ADR-015).
- No front, `ResourceScreen`/`RecordDetail`/`ActionForm`/`FieldInput` em `@demo-base/ui`.
- **API por domínios** (ADR-016): `app/Domain/<Modulo>`, `make module`, `ModuleBoundaryTest`, primeiro módulo `System`.
- O `Wizard` ficou de fora (o rodaro tem pronto).

## 4. Entrar e sair — oka6: Auth — FEITO (2026-11-26, ADR-017)
- Login, logout, esqueci/redefinir senha.
- Link de acesso por e-mail (também é o primeiro acesso).
- Regra de senha configurável.

## 5. Usuários (Resource) — oka6: Users — FEITO (2026-11-26, ADR-018)
- Nome, e-mail, foto, perfil, página inicial, ativo.
- Enviar e reenviar acesso, desativar/reativar. (Encerrar sessões → bloco 7.)
- Trouxe do bloco 6 o mínimo de perfis: a tabela, o Administrador e o vínculo da pessoa.

## 6. Perfis e permissões (Resource) — oka6: Profiles + Resources — FEITO (2026-11-26, ADR-020)
- **Super administrador (ADR-019):** flag `is_superadmin`, `make superadmin NAME= EMAIL=`, campo na tela de Usuários só para super admin.
- Permissões agrupadas, sincronizadas das rotas (`permissions:sync`).
- "Exige MFA" por perfil. O Administrador é perfil de sistema.
- Menu por permissão, páginas 403 e 404.

## 7. Meu perfil (Vue) — oka6: authProfile — FEITO (2026-11-26, ADR-021)
- MFA **obrigatório** para super administrador, configurado já no primeiro acesso (ADR-019).
- Nome, foto, senha.
- MFA opcional/obrigatório, com códigos de recuperação.
- Meus dispositivos, aviso de dispositivo novo, "não fui eu".

## 8. Auditoria — FEITO (2026-11-26, ADR-022)
- Trait `Audited`, eventos de acesso.
- Tela Auditoria (Resource), Histórico na ficha.

## 9. Estados e cidades — FEITO (2026-11-26, ADR-023)
- Tabelas, carga do arquivo, `ibge:sync`.
- Fontes `states` e `cities` (dependente), CEP.

## 10. Operação — painel do super administrador (ADR-019) — FEITO (2026-11-26, ADR-024)
- Saúde do sistema, Horizon, Pulse, backups e informações da instalação. Só super administrador (`system.panel`).
- Backup diário + tela Backups.
- Depois (ADR-027): a área da plataforma ganhou menu próprio em `/plataforma/...`, com o botão de voltar.

## 11. Portal (`apps/portal`) — FEITO (2026-11-26, ADR-025)
- Login (senha ou link), esqueci a senha.
- Meu perfil, como o item 7.
- Página inicial vazia.
- No `apps/web`, a tela Clientes do portal (Resource).
- Google desligado por padrão.

## 12. Exemplo "Contatos" — FEITO (2026-11-26, ADR-026)
- Resource com todos os campos.
- Painel com gráficos.
- `make remove-example`.

## 13. Consolidar — FEITO (2026-11-26)
- Conferir que toda decisão vigente está em `ARQUITETURA.md`/`PADROES.md` (o que vai para os projetos novos).
- Gerar o `make docs-bundle` final para o ChatGPT. Criar um projeto de teste com `make new-project` e rodar `make test` nele.

## 14. Aparência — FEITO (2026-11-26, ADR-028)
- Administração → Aparência (só super administrador): nome, 10 temas prontos com claro e escuro, cores com contraste
  conferido, logo e ícone; vale para os dois apps e os e-mails.
- Claro / escuro / automático por pessoa em "Meu perfil".

## 15. Notificações e push — FEITO (2026-11-26, ADR-029)
- Sino, tela "Notificações", e-mail e push por tipo com as preferências de cada pessoa, horário comercial, portal.
- Aparelho novo, sessões encerradas e os alertas da plataforma; o botão "Enviar teste".

## 16. Termos e políticas — FEITO (2026-11-26, ADR-030)
- Documentos por front, versões imutáveis, novo aceite a cada versão (a API barra), "Não aceito" faz sair.
- Prova do aceite com exportar, página pública com as versões, aviso pela fila a quem aceitou a anterior.

## 17. Menus, ícones e permissões — FEITO (2026-11-27, ADR-031)
- Menu vindo da API com ícones (grupos e itens), menu recolhível, editável em Plataforma → Menus.
- Permissões sem rota no módulo, rótulos editáveis e órfãs apagáveis em Plataforma → Permissões; unicidade testada.

## 18. Ajuda de cada tela — FEITO (2026-11-27, ADR-032)
- O "?" em toda tela, a central de ajuda (/ajuda) nos dois apps, os textos em Markdown e o teste que barra tela sem
  ajuda. Exemplo de permissão que muda o Início (gráficos).

## 19. Datas e fusos — FEITO (2026-11-27, ADR-033)
- Banco e Laravel sempre em UTC, fuso de exibição no `.env` (`APP_DISPLAY_TIMEZONE`), conversão num só lugar
  (`LocalTime`), filtro por dia local, agendador na hora local e testes que barram.

## 20. Instalar como app — FEITO (2026-11-27, ADR-034)
- Manifesto e ícones leves gerados pela API a partir da aparência, convite no rodapé ("Agora não" por 7 dias), cartão
  em Meu perfil, "Sem conexão" e a ajuda "Instalar como app", nos dois apps.

## 21. Cache — FEITO (2026-11-27, ADR-035)
- Cache só no Redis, por grupos (perfis, menus, permissões, aparência, termos, ajuda, estados e cidades, sino,
  painéis), limpo sozinho quando o dado muda e pelo super administrador em Plataforma → Cache.

## 22. Ligar e desligar módulos — FEITO (2026-12-10, ADR-037)
- Plataforma → Módulos: o super administrador libera cada módulo para o cliente na entrega. Desligado, o módulo some
  (menu, telas, ajuda, permissões, rotas, ouvintes, sino) e os dados ficam. Módulo novo nasce desligado no cliente.

## Fica para quando um projeto precisar
Multi-empresa/revenda · imagens de produção (ADR-013) · cadastro público da equipe · token para desktop/mobile (ADR-004) · WhatsApp ·
login social para a equipe (nunca).
