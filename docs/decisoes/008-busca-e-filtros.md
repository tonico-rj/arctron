# 008 — Busca e filtros de compras

## Contexto

O dashboard precisa listar compras filtrando por código, cliente (nome,
e-mail, CPF), data e valor.

## Decisão

- Filtros de texto usam **"contém"** (`LIKE '%texto%'`), sem diferenciar
  maiúsculas e minúsculas: digitar `silva` encontra "Maria Silva".
  Os caracteres `%` e `_` digitados são escapados e buscados literalmente.
- O parâmetro `busca` procura o mesmo texto em código, nome, e-mail e CPF,
  pensado para um campo de busca único no frontend. Ele é combinado com os
  demais filtros por **E** (`(código OU cliente) E uf E período...`).
- Período: `data_fim` inclui o dia inteiro. A condição é
  `data_compra < dia seguinte`, que continua usando o índice de `data_compra`
  (`DATE(data_compra) <= ...` impediria o uso do índice).
- Faixa de valor aplicada sobre `valor_total`, o "Valor" do enunciado (ver 002).
- Ordenação somente por campos permitidos, com desempate por `id`, para que a
  paginação seja estável.
- Paginação de 15 itens por padrão e máximo de 100 por página.

## Consequências

- `LIKE '%texto%'` não usa índice. Para o volume do desafio isso é irrelevante;
  com milhões de compras, a evolução seria um índice `FULLTEXT` ou um motor de
  busca (Meilisearch, Elasticsearch).
