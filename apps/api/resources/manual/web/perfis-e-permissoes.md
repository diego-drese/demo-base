# Perfis e permissões

## Perfil
Um perfil é um conjunto de permissões: "Vendas", "Financeiro", "Atendimento". Cada pessoa tem um perfil, e o menu
mostra só o que ele libera. Cadastre e altere em **[Perfis](/administracao/perfis)**.

- **Administrador** pode tudo do sistema (não se edita nem se apaga).
- **Super administrador** é quem cuida da instalação: além de tudo, vê a área da **Plataforma**.

## Permissão
Cada permissão libera uma tela ou uma ação ("Ver contatos", "Cadastrar e alterar usuários"). Elas aparecem sozinhas
em Perfis quando o sistema ganha uma tela nova.

<!-- [exemplo:inicio] -->
## Para testar
O exemplo do {produto} tem a permissão **Ver os gráficos de contatos no Início**:
1. Em [Perfis](/administracao/perfis), crie um perfil sem ela e marque um usuário com esse perfil.
2. Entre com esse usuário: o Início mostra só as boas-vindas.
3. Marque a permissão no perfil e recarregue: o Início passa a mostrar os gráficos.
<!-- [exemplo:fim] -->

## Quem pode mudar os nomes
O super administrador pode trocar como cada permissão aparece em Perfis, em **Plataforma → Permissões**.
