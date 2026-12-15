# 010 — Dependências PHP em volume do Docker

## Contexto

No Docker Desktop (Windows/Mac), ler arquivos de uma pasta do host montada no
container é lento. O Laravel carrega centenas de arquivos de `vendor/` a cada
requisição: cada resposta levava de 5 a 7 segundos e cada comando `artisan`,
cerca de 15 segundos.

## Decisão

- `backend/vendor` fica em um volume do Docker (`vendor_backend`),
  compartilhado pela API e pelo worker da fila. O código do projeto continua
  montado da pasta do host (edição e hot reload inalterados).
- O entrypoint executa `composer install` quando o volume está vazio
  (primeira subida) **ou** quando o `composer.lock` mudou desde a última
  instalação (hash guardado em `vendor/.hash-composer-lock`). Assim um
  `git pull` com pacotes novos não exige nenhum passo manual.

## Resultado

| Medida                     | Antes  | Depois |
|----------------------------|--------|--------|
| Inicialização do Laravel   | 15,5 s | 0,45 s |
| Requisição à API           | 5–7 s  | 0,2–0,3 s |
| Suíte de testes            | minutos | ~30 s |

## Consequências

- O editor (VS Code) não enxerga automaticamente as bibliotecas instaladas no
  volume, o que afeta só o autocompletar. Para copiá-las para o host:
  `docker compose cp api:/var/www/html/vendor backend/`.
- `docker compose down -v` apaga o volume; na subida seguinte as dependências
  são reinstaladas automaticamente.
