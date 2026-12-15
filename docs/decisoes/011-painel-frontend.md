# 011 — Painel no frontend

## Contexto

O enunciado pede um dashboard com os indicadores e uma listagem de compras com
filtros. Os dados vêm de `GET /api/indicadores` e `GET /api/compras`, que já
aceitam os mesmos filtros.

## Decisão

**Estado e dados**

- Os filtros ficam **na URL** (`?uf=RJ&busca=maria`). Recarregar a página ou
  compartilhar o link mantém o mesmo recorte, e o mesmo conjunto de filtros
  vale para o painel e para a listagem: trocar de aba não perde nada.
- O período é escolhido por atalhos ("Últimos 30 dias", "Este ano"...) e
  convertido em `data_inicio`/`data_fim` só na hora de chamar a API.
- Os campos de texto são aplicados com atraso de 400 ms, para não disparar
  uma requisição por tecla.
- O React Query mantém os dados anteriores na tela (esmaecidos) enquanto um
  novo filtro carrega, em vez de piscar uma tela de carregamento.

**Visualização**

- Os totais são **números em destaque**, não gráficos: um número sozinho
  comunica melhor que um gráfico de uma barra só. "Valor pago" é o principal.
- Evolução mensal em **gráfico de área** de uma série; rankings de clientes,
  produtos e estados em **barras horizontais** ordenadas, com o valor escrito
  na ponta de cada barra.
- Rankings de clientes e produtos mostram os **5 maiores** e expandem para os
  10 com "Mostrar todos". A escolha vale para gráfico e tabela, então trocar a
  visão não muda o número de linhas e os cartões vizinhos ficam com a mesma altura.
- **Vendas por estado em mapa** (coroplético) com a tabela de totais por UF ao
  lado. A cor usa uma escala sequencial de um tom (azul claro = pouco, escuro =
  muito) em 5 faixas por **quantil**: cada faixa reúne um número parecido de
  estados. Com faixas de largura igual, um estado que vende muito mais deixaria
  todos os outros na mesma cor. Estados sem vendas ficam em cinza, fora da
  escala. Clicar num estado destaca a linha da tabela, e vice-versa.
- Os contornos vêm da malha oficial do IBGE, simplificados e convertidos em SVG
  uma única vez (`contornosEstados.ts`, 8 kB): o mapa não depende de biblioteca
  nem de requisição externa.
- **Uma cor só** nos gráficos: cada gráfico mede uma única grandeza, então
  cores diferentes por barra sugeririam categorias que não existem. A paleta
  tem versões para tema claro e escuro, com contraste verificado.
- Todo gráfico tem uma **visão em tabela** (acessibilidade e conferência dos
  números) e um tooltip acessível também pelo teclado.
- Os valores chegam positivos da API; o **desconto é exibido negativo e em
  vermelho** somente na tela (ver [002](002-valores-monetarios.md)).
- Datas são exibidas como a API as envia (horário de Brasília), sem conversão
  para o fuso do navegador.

## Consequências

- Gráficos com Recharts aumentam o tamanho do JavaScript (~600 kB sem
  compressão). Aceitável para um painel interno; se necessário, o gráfico pode
  ser carregado sob demanda.
- Os testes do frontend (Vitest + Testing Library) simulam a API com `fetch`
  falso: cobrem formatação, filtros, rankings e as duas telas, sem depender do
  backend rodando.
