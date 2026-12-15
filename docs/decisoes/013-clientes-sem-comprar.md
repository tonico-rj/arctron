# 013 — Clientes sem comprar e percentual de desconto

## Contexto

O painel ganhou dois indicadores fora do enunciado: o peso dos descontos no
faturamento e os clientes que estão há 30, 60 ou 90 dias sem comprar, para
apoiar campanhas de reativação.

## Decisão

- **Percentual de desconto:** `compras.percentual_desconto` em `GET /api/indicadores`,
  calculado no MySQL como `SUM(valor_desconto) * 100 / SUM(valor_total)`, com
  2 casas. O gráfico mensal passou a barras empilhadas (valor pago + desconto),
  de modo que a altura da barra é o valor bruto.
- **Clientes sem comprar:** `GET /api/indicadores/clientes-inativos`.
  - **Faixas exclusivas:** até 30, 31 a 60, 61 a 90 e mais de 90 dias
    (`App\Enums\FaixaInatividade`). Cada cliente fica em uma só faixa e a soma
    das faixas é o total de clientes.
  - Dias = `DATEDIFF(hoje, MAX(data_compra))`: conta por data, não por 24 horas.
    Compras com data futura contam como 0 dias.
  - **O período do painel não se aplica.** A última compra é sempre a mais
    recente de todas; com o filtro de período, quem comprou ontem (fora do
    período) apareceria como inativo. Valem os filtros de estado e origem e a
    busca por nome, e-mail ou CPF, que filtra **clientes** (não compras): a
    última compra continua sendo a mais recente de todas.
  - A lista vem paginada, de quem está há mais tempo sem comprar para o mais
    recente, e pode ser filtrada por faixa (`faixa=mais_de_90`).
  - Sem cache: depende da data de hoje e é uma única agregação por cliente.
- **Aba "Clientes" no frontend** com esse estudo. Nela a barra de filtros mostra
  só Estado e Busca; o período fica escondido porque não se aplica.
- **Cores de status** por faixa: verde (até 30), amarelo (31 a 60), laranja
  (61 a 90) e vermelho (mais de 90), na progressão de alerta. São os tons de
  status da paleta de referência, iguais nos temas claro e escuro. Amarelo e
  laranja ficam abaixo de 3:1 no fundo claro e próximos entre si; por isso a
  cor nunca aparece sozinha: cada faixa tem o nome escrito e, na lista, o
  número de dias.

## Consequências

- A aba Clientes não tem filtro de período; ao voltar ao Painel, o período
  escolhido antes continua na URL.
- Faixas diferentes (ex.: 15/45 dias) exigem mudar só o enum.
