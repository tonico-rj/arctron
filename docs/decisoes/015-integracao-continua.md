# 015 — Integração contínua (GitHub Actions)

## Contexto

Até aqui os testes, o estilo e os tipos eram conferidos à mão antes de cada PR.
Um avaliador (ou outra pessoa do time) precisa ver que a `main` está sempre
verde sem rodar nada localmente.

## Decisão

- Workflow `.github/workflows/integracao-continua.yml` em todo push, de qualquer
  branch (o resultado aparece no pull request da branch; como o repositório não
  recebe forks, não é preciso disparar também em `pull_request`, o que duplicaria
  as execuções), com dois jobs em paralelo:
  - **Backend:** PHP 8.4 com as mesmas extensões da imagem Docker, MySQL 8.4
    como serviço (os testes dependem de colunas geradas e CHECK constraints,
    ver decisão 004), Pint (`--test`), Larastan e `php artisan test`.
  - **Frontend:** Node 22, `npm ci`, build (TypeScript + Vite), oxlint e Vitest.
- No CI, PHP e Node rodam direto no runner, sem Docker Compose: é mais rápido e
  o ambiente já é descartável. A regra "tudo via container" vale para a máquina
  de desenvolvimento.
- **Larastan no nível 6.** Os níveis 7 e 8 apontam principalmente o tipo das
  linhas devolvidas pelo Query Builder (`stdClass`), sem bugs reais; subir o nível
  exigiria anotações que poluem o código. Exceção registrada no `phpstan.neon`:
  métodos do provider pt_BR do Faker (`cpf`, `stateAbbr`), que o PHPStan não
  enxerga.
- Testes não chamam serviços externos: fila `sync`, cache `array`, e-mail
  `array` e Gemini simulado (`Http::fake`, chave vazia no `phpunit.xml`).
- Um novo push na mesma branch cancela a execução anterior.

## Consequências

- O status aparece em cada PR e no selo do README.
- Para deixar o merge bloqueado quando o CI falha, basta ativar a proteção da
  branch `main` no GitHub (Settings > Branches > "Require status checks").
- Localmente, os mesmos comandos rodam via container (ver CLAUDE.md).
