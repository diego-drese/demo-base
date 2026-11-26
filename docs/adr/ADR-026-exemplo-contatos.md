# ADR-026 — Exemplo Contatos e `make remove-example`

**Status:** ACEITA · **Data:** 2026-11-26 · **Origem:** construção do bloco 12. Detalha o ADR-012 (módulo de exemplo,
OD-14 → a).

## O exemplo
É o jeito de fazer um cadastro, para copiar.
- **Módulo `Example`** (`app/Domain/Example`):
  - model `Contact` (`Audited`, exclusão lógica);
  - enum `ContactKind` (pessoa/empresa);
  - `Document` (CPF/CNPJ);
  - Actions `SaveContact` (a regra) e `ContactsSummary` (o painel).
- **Campos:**
  - tipo, nome, CPF/CNPJ (máscara + dígito verificador no domínio), e-mail, telefone;
  - nascimento/fundação;
  - CEP que preenche rua, bairro, estado e cidade;
  - estado → cidade (select2 dependente);
  - etiquetas (várias), limite de crédito (centavos), observações (editor, HTML limpo), foto (privada).
- **Tela "Contatos" (Resource):**
  - pílulas Todos/Pessoas/Empresas;
  - filtros por estado (select2), etiqueta e período; busca por nome, e-mail, documento e telefone;
  - ordenação, ficha com Histórico, exportar, excluir.
- **"Painel de contatos":** `UiStatCard` (o número leva à lista filtrada) e `UiChart` em linha, barras e rosca, com os
  dados de `GET /api/v1/example/contacts/summary`.
- **Fronteira de domínio:** o Example só sabe de estado e cidade pela porta `Territory\Ports\PlaceNames`.
  - A tela (camada HTTP) pode juntar as tabelas para a lista.
  - O histórico mostra "Porto Alegre · RS", pelo novo gancho `auditValue()` do `Audited`.
- **Permissões:** `example.contacts.view` / `example.contacts.manage`, no grupo Cadastros.
- `make seed-example`: 60 contatos de mentira no dev.

## `make remove-example`
- Apaga as pastas do exemplo e as linhas marcadas nos arquivos da casca:
  - linha solta: `[exemplo]`;
  - bloco: `[exemplo:inicio]` … `[exemplo:fim]`.
- Pede para digitar "sim"; no CI, `--sim`. Depois, `make fresh` no dev.
- **O CI roda a API e os fronts duas vezes, com e sem o exemplo.** A casca nunca passa a depender dele. Os nomes dos
  jobs "com" continuam os que as regras das branches exigem.
- **Achado:** o Pint reordena os `use` do PHP e leva o comentário junto, para a linha vizinha. Por isso, nos arquivos
  de configuração, o exemplo entra pelo nome da classe em texto, não pelo `use`.
- O projeto novo nasce com o exemplo (é documentação viva). Quem não quiser roda `make remove-example`.
