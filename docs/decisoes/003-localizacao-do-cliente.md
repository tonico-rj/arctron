# 003 — Localização do cliente

## Contexto

O desafio não pede localização, mas "vendas por estado/cidade" enriquece o
dashboard. Pedidos de e-commerce (como o WooCommerce) já trazem esse dado no
endereço de cobrança.

## Decisão

- Campos **opcionais** `cidade` e `uf` na tabela `clientes`.
- Uma compra enviada sem esses campos continua válida, conforme o enunciado.

## Alternativa considerada

Guardar o endereço **na compra** (endereço de entrega). É mais rigoroso: se o
cliente se mudar, as compras antigas continuam associadas à cidade onde
aconteceram. Com o endereço no cliente, o histórico "acompanha" a mudança.

## Consequências

Para o escopo do desafio, a localização no cliente é suficiente e mais simples.
Se a análise geográfica se tornar crítica, a evolução natural é mover (ou
copiar) cidade/UF para `compras` no momento da venda.
