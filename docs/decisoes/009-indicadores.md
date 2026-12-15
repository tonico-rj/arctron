# 009 — Indicadores agregados

## Contexto

O item 3 do enunciado lista indicadores (totais e médias de compras,
descontos, produtos, por cliente e por produto) sem definir exatamente cada
fórmula.

## Decisão

- `GET /api/indicadores` aceita **os mesmos filtros** da listagem
  (`App\Consultas\FiltrarCompras` é compartilhado): o dashboard filtrado mostra
  números coerentes com a lista de compras.
- Toda soma e média é feita pelo MySQL sobre `DECIMAL`, com `ROUND(..., 2)`.
- Interpretações adotadas:

  | Indicador do enunciado            | Cálculo |
  |-----------------------------------|---------|
  | Quantidade de compras             | `COUNT(*)` |
  | Valor total / médio de compras    | `SUM/AVG(valor_total)` (bruto) e `SUM/AVG(valor_final)` (pago) |
  | Valor total / médio de descontos  | `SUM/AVG(valor_desconto)`; a média considera **todas** as compras (inclusive sem desconto) e `quantidade_com_desconto` é informada à parte |
  | Valor total de produtos           | `SUM(itens_compra.valor_total)` |
  | Valor médio de produtos           | preço médio por unidade vendida: `SUM(valor dos itens) / SUM(quantidade)` |
  | Por cliente                       | ranking pelo valor pago (`valor_final`), com total, média e quantidade de compras |
  | Por produto                       | ranking pelo valor vendido, com quantidade, média por compra e preço médio unitário |

- Valores de produtos são **brutos**: o desconto é concedido na compra inteira
  e não é rateado entre os itens.
- Extras para o dashboard: vendas por UF e evolução mensal.
- **Cache** de 10 minutos por combinação de filtros. A chave inclui uma
  "versão" que muda a cada compra registrada (listener síncrono
  `InvalidarCacheIndicadores`), então uma compra nova aparece na consulta
  seguinte.

## Consequências

- Compras gravadas sem passar pela aplicação (ex.: SQL manual ou seeder) só
  aparecem após o cache expirar (até 10 minutos) ou ser limpo
  (`php artisan cache:clear`).
- Se o rateio do desconto por produto se tornar necessário, ele pode ser
  calculado proporcionalmente ao valor de cada item.
