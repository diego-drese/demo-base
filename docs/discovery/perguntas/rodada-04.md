# Rodada 04: fechar a casca

Avaliação da rodada 03: `docs/adr/ADR-009-casca-enxuta.md` e `docs/01-ESCOPO-V1.md`. São as duas últimas dúvidas antes de
construir. Responda em **Resposta:** e peça "avalie a rodada 04". Se preferir, responda só "segue o recomendado".

## 1. O corte está certo?
Leia `docs/01-ESCOPO-V1.md`. A seção "Fica para quando um projeto precisar" tirou da v1:
- cadastro público da equipe;
- acesso de suporte;
- token para desktop/mobile;
- auditoria completa.

Algum desses precisa voltar? Algo entrou e devia sair?

**Resposta:**
Só auditoria, isso sim
## 2. De onde vem a lista de permissões? (OD-11)
- (a) **Das rotas, como no oka6.** Cada rota da API declara a permissão, o grupo e o rótulo:
  `->permission('users.manage', group: 'Administração', label: 'Usuários')`. Um comando (ou o deploy) sincroniza a tabela
  `permissions`, e a tela de perfis mostra tudo agrupado. Rota nova já aparece na tela, sem manter lista à mão. O Administrador
  recebe as novas sozinho. **(recomendado: é o jeito que você já usava, sem manutenção)**
- (b) **Enum no código, como no seadv2:** a lista fica no enum `Permission`, com uma cópia no front e um teste que confere as
  duas. É mais controlado, mas cada permissão nova mexe em três lugares.

**Resposta:**
A
## 3. Entendi certo a sua resposta 1 da rodada 03? (OD-12)
O que entendi: o sistema é sempre multi-empresa por baixo, mas quase sempre roda com uma empresa só. Nesse caso:
- não aparece "empresa" em nenhuma tela;
- o `apps/admin` nem sobe; quem cuida de tudo é o Administrador no `apps/web`.

O `apps/admin` só sobe quando o cliente revende a plataforma.

- (a) Isso mesmo.
- (b) Não (explicar).

**Resposta:**
Nao, remove multiempresa, nao afz sentido isso em uma casca. o Oka6 nao tinha isso isso é regra de nogvio vem depois reutilizando 
Eu quero mais iniciar de lagu lugar exemplo. Ter os componentes que ja fizemos nos projetos, multipla busca, editor de texto. inoput de moeda. calaro que cada projeto vai ter o seu 
mas temos um padrao se nao cada projeto a partir de agoira vai ficar muito parecido, e se eu precisar dar manutencao sem um agente de IA saberei o padrao