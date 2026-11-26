# demo-base — instruções para o agente

Base comum de gestão (usuários, empresas, perfis/permissões, MFA, sessões, foto, vários fronts) para os projetos do Diego.
Projeto novo nasce copiando este. Fonte principal do código: `~/projects/seadv2` (`apps/api/app/Domain/Identity`,
`apps/web`). Referências: allux (monorepo, deploy, imagens separadas, token), prospek (front, tema white-label), rodaro
(módulos por domínio, perfis). Antes de implementar, ler o código parecido nelas e reaproveitar.

## Ao iniciar / terminar uma sessão
- Ler a última entrada de `docs/discovery/DIARIO.md`, `docs/17-OPEN-DECISIONS.md` e os ADRs em `docs/adr/`.
- Ao terminar, registrar no DIARIO o que foi feito e o próximo passo. Decisão nova vira ADR; dúvida vira OD.

## Como o Diego trabalha
- Perguntas vão em arquivo (`docs/discovery/perguntas/rodada-NN.md`, campo **Resposta:**); ele pede "avalie a rodada NN".
- Documentação, textos de interface e commits em português; código e identificadores em inglês.
- Não colocar regra de negócio de um projeto específico no base.
- Sempre Docker; não instalar PHP/Composer/Node no host.
- Commits terminam com `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
