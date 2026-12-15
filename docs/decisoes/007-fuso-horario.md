# 007 — Fuso horário

## Contexto

A coluna `DATETIME` do MySQL não guarda fuso horário. Sem tratamento,
`"10:30-03:00"` e `"10:30Z"` seriam gravados como o mesmo horário, embora
sejam instantes diferentes.

## Decisão

- A aplicação usa o fuso `America/Sao_Paulo` (`APP_TIMEZONE`).
- Toda data recebida é convertida para esse fuso antes de ser gravada.
  Ex.: `2026-12-15T13:30:00Z` é gravado como `2026-12-15 10:30:00`.
- As respostas da API sempre informam o fuso: `2026-12-15T10:30:00-03:00`.

## Alternativa considerada

Gravar em UTC e converter só na exibição: é o padrão em sistemas globais. Como
o negócio e os relatórios são brasileiros, gravar no horário de Brasília deixa
filtros por dia ("compras de 15/12") corretos direto no SQL.

## Consequências

Se o sistema passar a atender outros fusos, a migração para UTC exigirá
converter os dados existentes.
