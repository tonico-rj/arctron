# 004 — Testes em MySQL

## Contexto

O padrão do Laravel é testar com SQLite em memória, que é rápido. Porém o
modelo de dados depende de recursos do MySQL (colunas geradas, `CHECK`
constraints, códigos de erro específicos), que o SQLite trata de forma
diferente.

## Decisão

Os testes rodam no MySQL, em um banco separado (`arctron_teste`), criado
automaticamente pelo script `docker/mysql/criar-banco-testes.sh`.

## Consequências

- Os testes comprovam as regras no mesmo banco usado em produção.
- O banco de desenvolvimento nunca é apagado pelos testes.
- A suíte fica um pouco mais lenta do que com SQLite em memória.
