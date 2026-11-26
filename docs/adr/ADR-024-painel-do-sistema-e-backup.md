# ADR-024 — Painel do sistema e backup

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 10. Detalha o ADR-019 (painel só do super
administrador) e revê a parte "Operação" do ADR-012: não há menu "Operação" nem permissões `operations.*`/`backups.manage`.
Tudo é `system.panel`. Base: `BackupController` do rodaro.

## Sistema → Saúde (`/sistema/saude`)
- **Verificações**, cada uma com OK / Atenção / Problema e uma frase para a pessoa:
  - banco (versão e tamanho);
  - Redis;
  - fila (Horizon rodando e último sinal do worker);
  - tarefas com erro nas últimas 24 h;
  - agendador (último sinal);
  - disco livre (atenção abaixo de 15%, problema abaixo de 5%);
  - backup (problema se o último tiver mais de 26 h ou se não houver nenhum).
- **Os sinais do worker e do agendador ficam no Redis** (`heartbeat:worker`, `heartbeat:scheduler`), além do arquivo
  que o healthcheck do container usa. Assim a API enxerga mesmo em outro servidor.
- **Informações da instalação:** ambiente, versão (`APP_VERSION`), PHP, Laravel, fuso, drivers, e-mail, backup,
  pessoas ativas.
- **Atalhos:** Horizon e Pulse (outra aba, mesmo login), Backups, Auditoria.
- Uma verificação que falha mostra "Sem resposta" e não derruba a tela.

## Backup (`spatie/laravel-backup`)
- **O que vai:** o banco (`mariadb-dump` em transação única, gzip) e os arquivos enviados (`storage/app/private` e
  `public`). O código vem do Git.
- **Quando:** todo dia pelo agendador. 02:00 limpa, 02:10 gera, 06:00 confere (`backup:monitor`).
  `BACKUP_ENABLED=false` desliga.
- **Para onde:** disco `BACKUP_DISK`.
  - No dev, `backups` (`storage/app/private/backups`), fora do Git e fora do público.
  - Em produção, um disco fora do servidor (S3; exige o pacote `league/flysystem-aws-s3-v3`).
- **Retenção:** todos por 7 dias, um por dia por 16 dias, um por semana por 8 semanas, um por mês por 4 meses, um por
  ano por 2 anos. Limite de `BACKUP_MAX_STORAGE_MB`.
- **Senha:** `BACKUP_ARCHIVE_PASSWORD` cifra o zip. A tela avisa quando está sem senha.
- **Avisos:** só as falhas mandam e-mail, para `BACKUP_NOTIFICATION_EMAIL`.
- **Conexão do dump com o banco:** o cliente da imagem é o MariaDB. Ele não aceita o certificado próprio do MySQL do
  compose, então a conexão segue cifrada sem conferir quem assinou. Em produção, com CA: `DB_DUMP_VERIFY_SSL=true`.

## Sistema → Backups (`/sistema/backups`)
- Lista os backups, mais novo primeiro, com data e tamanho.
- **Baixar:** só um arquivo que a lista mostra, nunca um caminho vindo do navegador. Fica na auditoria.
- **Fazer backup agora:** vai para a fila. No máximo 3 pedidos a cada 10 minutos. Fica na auditoria.
- Apagar não existe na tela: quem apaga é a retenção.

## Restaurar
- Receita em `docs/PADROES.md`.
- No dev, `make restore-db F=backup.zip` pede confirmação e troca o banco de dev.
- Em produção, restaure primeiro num ambiente separado e confira.

## Rotas (todas com `can:system.panel`)
| API | Para quê |
|---|---|
| `GET /api/v1/system/status` | verificações, informações, atalhos |
| `GET /api/v1/system/backups` | a lista |
| `POST /api/v1/system/backups` | fazer agora (fila) |
| `GET /api/v1/system/backups/download?disco=&arquivo=` | baixar um da lista |
