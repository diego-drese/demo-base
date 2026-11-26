# ADR-023 — Estados e cidades do IBGE

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 9. Detalha o ADR-012 ("Estados e cidades do
IBGE"). Base: `ImportCities` do seadv2.

## Decisão
- **O número de cada estado e cidade é o próprio código do IBGE:** RS = 43, Porto Alegre = 4314902. Os dois primeiros
  dígitos da cidade são o estado.
  - O CEP (ViaCEP) já traz esse código. O `usePostalCode` entrega `stateId` e `cityId` prontos para o select2, sem
    consulta extra.
  - O número é o mesmo em todo banco (dev, homolog, produção, projeto novo). Exportar, importar e comparar não precisam
    de "de-para".
- Tabelas `states` (sigla, nome, região) e `cities` (estado, nome, `search_name` sem acento), no módulo `Territory`.
- **Carga:** a migration lê `database/data/ibge-municipios.json`, que fica no repositório. São 27 estados e 5.571
  municípios, baixados da API de localidades do IBGE em 2026-11-26. Funciona sem internet, e os testes sempre têm os
  dados.
- **Atualizar:** `php artisan ibge:sync` pela API do IBGE. Atualiza pelo código, acrescenta os novos e nunca apaga. Se a
  resposta vier com menos de 5.000 municípios, recusa e não mexe em nada. `ibge:sync --arquivo` relê o arquivo do
  repositório.
- **Fontes do select2:**
  - `states`: busca pelo nome ou pela sigla ("rs");
  - `cities`: depende de `states` (vazio = o Brasil todo); busca sem acento ("sao jose" acha "São José").
  - Qualquer pessoa logada usa as duas.
- Outros módulos guardam `state_id` / `city_id` e pegam o nome pelas fontes.

## Correção junto
O `UiSelect2` mostrava o número ("42") quando o valor vinha do código (o CEP preenchia), porque só buscava o nome ao
abrir a tela ou quando mudava o campo de que depende. Agora pergunta o nome ao servidor sempre que aparece um valor que
ele não conhece. Há um teste.
