# Imagem Node de desenvolvimento/CI do monorepo (Node 22 LTS + pnpm), como no allux e no seadv2.
FROM node:22-alpine
# tini: init como PID 1, recolhe processos órfãos (zumbis) do Vite e das ferramentas (ver ARQUITETURA, "Containers").
RUN apk add --no-cache tini && npm install -g pnpm@10 && pnpm --version
WORKDIR /workspace
# Trocar o ENTRYPOINT zera o CMD herdado da imagem base: ele volta aqui.
ENTRYPOINT ["/sbin/tini", "--", "docker-entrypoint.sh"]
CMD ["node"]
