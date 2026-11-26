# ADR-016 — A API é construída por domínios

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** Diego, durante o bloco 3: "na API, vamos usar domínios, separar todas
as regras no backend como fizemos nos projetos anteriores. Então, além de uma casca, é o modo de construir as coisas."
Base: ADR 0001 do rodaro e ADR-066 do seadv2 (que já é o padrão do rodaro com isolamento).

## Decisão
Toda regra de negócio mora num **módulo de domínio** em `apps/api/app/Domain/<Modulo>`. As camadas de fora (HTTP,
telas, comandos, jobs) só recebem, validam o formato e **chamam o domínio**.

```
apps/api/app/
  Domain/<Modulo>/
    <Modulo>Module.php  a classe do módulo (rotas, migrations, listeners, bindings), listada em config/modules.php
    Actions/            o que se faz: uma classe por caso de uso (CreateContact, ArchiveContact). AQUI fica a regra.
    Models/             os models do módulo (dele e só dele)
    Enums/  Data/       situações e objetos de dados (DTOs)
    Events/             o que aconteceu (público: outros módulos podem ouvir)
    Ports/              interfaces que o módulo oferece a outros (público)
    Listeners/          reações a eventos de qualquer módulo
    Exceptions/         recusas do domínio (estendem DomainException → 422 legível na tela)
  Http/Controllers/Api/V1/<Modulo>/   controllers finos
  Http/Panel/Resources/<Modulo>/      telas de lista/cadastro (ADR-015): descrevem e chamam as Actions
  Http/Options/                       fontes do select2
  Infrastructure/<Provedor>/          adaptadores de serviços externos (e-mail, pagamento, WhatsApp...)
apps/api/database/migrations/<modulo>/  migrations do módulo
apps/api/routes/modules/<modulo>.php    rotas do módulo, montadas em /api/v1
apps/api/tests/{Feature,Unit}/<Modulo>/ testes do módulo
```

## Regras (o teste `ModuleBoundaryTest` barra as que dá para barrar)
1. **Regra de negócio só em `Domain/<Modulo>/Actions`** (ou em serviços do domínio). Controller, Resource, comando e job só
   chamam a Action. Se a mesma regra aparece em dois lugares, ela está no lugar errado.
2. **Um módulo só usa de outro o que é público:** `Ports` (interfaces) e `Events`. Nunca os Models, Actions ou Enums do outro.
   *Barrado pelo teste.*
3. **O domínio não conhece HTTP nem provedores:** nada de `App\Http` ou `App\Infrastructure` dentro de `App\Domain`. O
   domínio fala com o provedor por uma interface em `Ports`, e o `<Modulo>Module::bindings()` liga ao adaptador.
   *Barrado pelo teste.*
4. **Recusa é exceção do domínio** (`DomainException` com uma mensagem para a pessoa). A tela mostra a mensagem como está.
5. **Cada módulo é dono das suas tabelas:** as migrations ficam em `database/migrations/<modulo>`. Outro módulo não escreve
   nelas.
6. **Módulo novo:** `make module n=Nome`. Cria as pastas, a classe, as migrations, as rotas, os testes e registra.

## Diferenças em relação ao seadv2
- Sem schema por módulo (o seadv2 usa Postgres com um schema para cada um; aqui é MySQL, um banco só).
- Sem outbox de eventos: os eventos são os do Laravel (`event()`, com listener que pode ir para a fila). Se um projeto
  precisar de entrega garantida entre módulos, o seadv2 tem o outbox pronto.
- Sem `office_id` (a casca é de um cliente só, ADR-010).

## Consequências
- O `App\Models\User` padrão do Laravel ainda está fora de um módulo. Ele vai para `Domain/Identity/Models` no bloco 4,
  junto com o login.
- `System` é o primeiro módulo: informações da instalação e, no bloco 10, a operação (backups).
- `docs/ARQUITETURA.md` e `docs/PADROES.md` ("Criar um módulo", "Criar uma regra de negócio") trazem isso para o dia a dia.
