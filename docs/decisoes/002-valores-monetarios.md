# 002 — Valores monetários

## Contexto

O desafio pede "Valor" e "Descontos" da compra sem dizer se o valor é antes ou
depois do desconto. Além disso, as métricas pedem totais e médias de compras e
de descontos, que precisam ser exatas.

## Decisão

1. **Três colunas em `compras`:**
   - `valor_total`: valor bruto, igual à soma dos itens. É o "Valor" recebido na API.
   - `valor_desconto`: desconto concedido.
   - `valor_final`: `valor_total - valor_desconto`, **coluna gerada pelo banco**
     (`GENERATED ALWAYS AS ... STORED`).
2. O mesmo princípio vale para `itens_compra.valor_total`
   (`quantidade * valor_unitario`, também gerado pelo banco).
3. **`DECIMAL(12,2)`**, nunca `FLOAT`: `float` tem erros de arredondamento
   (0,1 + 0,2 = 0,30000000000000004). No PHP, os models usam o cast
   `decimal:2`, que devolve string, e somas são feitas em SQL.
4. **Valores sempre positivos no banco**, garantidos por `CHECK` constraints:
   - `valor_total >= 0`, `valor_desconto >= 0`, `valor_unitario >= 0`, `quantidade > 0`
   - `valor_desconto <= valor_total` (logo, `valor_final` nunca é negativo)

   O desconto aparece como negativo (e em vermelho) apenas na exibição.

## Consequências

- `valor_final` nunca fica inconsistente, nem com um `UPDATE` feito fora da
  aplicação. Ainda assim é uma coluna comum para filtros, índices e somas.
- As regras são aplicadas pelo banco, mesmo que a validação da API falhe.
  A API também valida, para devolver mensagens amigáveis (422).
- A regra "soma dos itens = valor_total" envolve duas tabelas e por isso é
  validada na aplicação, não por constraint.
- Requer MySQL 8.0.16+ ou MariaDB 10.2+ (colunas geradas e `CHECK`).
