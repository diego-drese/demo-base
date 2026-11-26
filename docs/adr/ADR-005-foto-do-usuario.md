# ADR-005 — Foto do usuário

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, rodada 01 (pergunta 6).

- Upload em `PUT /api/v1/me/avatar` (como no seadv2). O admin da empresa também pode trocar a foto de um membro.
- Disco configurável (`AVATARS_DISK`): `local` no dev, S3/MinIO em produção. Prefixo `avatars/<user_id>/`.
- O servidor valida o tipo (jpeg, png, webp), recorta em quadrado e gera 2 tamanhos (64 e 256 px, em webp). O original não é guardado.
- O front recebe a URL (assinada se o disco for privado). Sem foto, mostra as iniciais.
