# Cache

O que o {produto} guarda pronto na memória (Redis) para responder rápido: as permissões de cada perfil, os menus, a
aparência, os termos em vigor, os textos da ajuda, as listas de estados e cidades, o número do sino e os painéis.

## Como usar
- Cada grupo se atualiza **sozinho** quando o dado muda (salvar um perfil, trocar um menu, publicar um termo…). Em
  geral não é preciso fazer nada aqui.
- **Limpar** um grupo faz o {produto} buscar aquele dado no banco de novo na próxima vez. Use se algo foi mudado por
  fora do sistema (direto no banco, por exemplo) e a tela ainda mostra o antigo.
- **Limpar tudo** limpa todos os grupos. Ninguém sai do sistema: sessões e a fila não são tocadas.
- A coluna **Limpo em** mostra a última vez que o grupo foi limpo, por alguém ou por uma mudança.
- Limpar fica registrado na auditoria.
