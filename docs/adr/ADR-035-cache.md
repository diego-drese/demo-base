# ADR-035 — Cache da aplicação: sempre no Redis, por grupos, com limpeza na Plataforma

**Status:** ACEITA · **Data:** 2026-11-27 · **Origem:** decisão da equipe ("onde for possível, cache no que é
consultado muitas vezes; o super admin pode limpar; cache sempre no Redis, nunca em arquivo ou banco").

## O pedido
- **Cache** no que é consultado muitas vezes e quase não muda (ex.: o menu e as permissões de cada perfil).
- **O super administrador pode limpar** os caches.
- **Sempre no Redis**, nunca em arquivo nem no banco.

## O que medimos (consultas por requisição, antes)
- **Tela Usuários:** a lista de perfis era consultada 7 vezes na mesma requisição (filtro, campos e ações).
- **Toda requisição** que confere permissão carregava o perfil da pessoa no banco.
- **`/me/menu`:** os itens de menu a cada chamada.
- **O sino:** uma contagem a cada 30 s por pessoa logada.
- **O painel de contatos:** 8 consultas, lendo a tabela inteira.
- **A ajuda:** o arquivo lido e o Markdown convertido a cada abertura.
- **Estados e cidades:** a busca ia ao banco a cada tecla.

## Como é
- **Só Redis:**
  - `config/cache.php` tem só o `redis` (e o `array`, dos testes);
  - o `AppServiceProvider` recusa subir com outro store;
  - a tabela `cache` do Laravel saiu (migration);
  - o Redis tem o banco 0 (sessões e fila) e o banco 1 (cache, travas, limites de tentativa).
- **`App\Support\Cache\AppCache`**, por grupos de `config/app_cache.php`:
  - `remember('grupo', 'chave', fn)` lê do cache ou calcula e guarda;
  - `forget('grupo')` limpa o grupo inteiro, e `forget('grupo', 'chave')`, uma chave só.
- **Cada grupo tem uma versão na chave** (`app:menu:v3:web:perfil-2`):
  - limpar é trocar a versão (INCR, atômico), e as chaves antigas somem pelo TTL;
  - não se varre nem se apaga o Redis, então sessões, filas, travas e o batimento da fila nunca são tocados.
- **Dentro de uma transação, a limpeza espera o commit.** Antes dele, outra requisição leria o banco velho e guardaria
  de novo.
- **TTL por grupo:** 1 dia no que "nunca muda" (nada fica velho para sempre se alguém mexer no banco por fora); 5 min
  no sino; 1 min nos painéis.
- **Limpeza sozinha:** quem muda o dado avisa (`booted()` do model ou a Action), e só quando o dado mudou de fato (o
  sync salva tudo a cada migrate). Todo `migrate`, e portanto todo deploy, limpa tudo.

| Grupo | O que guarda | Quem limpa |
|---|---|---|
| perfis | as permissões de cada perfil (`Role::cached`, `User::profile()`) e a lista de perfis dos campos | salvar ou apagar um perfil |
| menu | o menu pronto por app e perfil (`MenuTree`) | item de menu, perfil, sync com órfãos |
| permissoes | o catálogo da tela de Perfis (`Permission::catalog`) | permissão alterada, sync com órfãs |
| aparencia | nome, cores, logo e ícone | salvar a aparência |
| termos | os documentos em vigor de cada front | publicar, mudar documento |
| ajuda | o HTML de cada texto (a chave leva a data do arquivo) | arquivo novo entra sozinho |
| territorio | as buscas de estado e cidade e os nomes | `ibge:sync` |
| notificacoes | as não lidas de cada pessoa | notificação nova, lida ou apagada |
| paineis | os números do painel de contatos (exemplo) | contato salvo ou apagado; 1 min |

- **Fontes de opções:** uma fonte do select2 que é igual para todos declara `cacheGroup()` (estados e cidades
  declaram).
- **Plataforma → Cache** (super administrador):
  - os grupos, com "Vale até" e "Limpo em";
  - "Limpar" em cada grupo e "Limpar tudo";
  - fica na auditoria (`system.cache_cleared`).
  - API: `GET /system/cache` e `POST /system/cache/clear`.
- **Linha de comando:** `php artisan app-cache:clear [grupo]` (`make cache-clear g=menu`).

## O que não entrou
- **A pessoa logada:** o usuário continua vindo do banco a cada requisição. Desativar alguém, encerrar um aparelho ou
  trocar o perfil vale na hora. Cache aqui seria trocar segurança por milissegundos.
- **Listas e cadastros (Resources):** mudam a toda hora e cada pessoa vê o seu recorte.

## Testes
- `CacheTest`:
  - só Redis (a configuração, sem tabela, o boot recusa arquivo e banco);
  - o perfil e o menu vêm do cache e mudam na hora ao salvar o perfil;
  - o sino acompanha as notificações novas e lidas;
  - estados e ajuda vêm do cache;
  - a limpeza espera o commit;
  - só o super administrador limpa, e fica na auditoria;
  - o comando.
- `system.test.ts`: a tela de Cache.
