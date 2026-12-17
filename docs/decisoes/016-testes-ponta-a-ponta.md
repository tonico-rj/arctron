# 016 — Testes de ponta a ponta (Playwright)

## Contexto

Os testes do backend chamam a API sem navegador, e os do frontend usam a API
simulada. Nenhum deles prova que as peças funcionam juntas: que uma compra
enviada pela API aparece na listagem e soma nos indicadores do painel, passando
pelo nginx, pelo proxy do Vite e pelo cache dos indicadores.

## Decisão

- **Playwright**, num projeto separado na pasta `e2e/`, com três testes do fluxo
  principal do desafio: registrar uma compra pela API (201, e 200 "duplicada" no
  reenvio), encontrá-la na listagem com o desconto negativo e o detalhe, e vê-la
  somada nos indicadores e no ranking do painel.
- **Jornada completa, só local:** um quarto teste faz uma venda na loja WooCommerce e a
  segue até Clientes, Compras e o assistente de IA, salvando capturas de tela. Ele é
  pulado quando a loja não está no ar (o CI não sobe a loja, que deixaria cada execução
  uns 2 minutos mais lenta), e o passo da IA é pulado sem a chave do Gemini, porque a
  resposta depende de um serviço externo com cota.
- **Roda no Docker, contra o ambiente de verdade:** serviço `e2e` (perfil `e2e`)
  com a imagem oficial do Playwright, na rede do Compose. Um comando só, igual em
  Windows, Linux, macOS e no CI: `docker compose --profile e2e run --rm e2e`.
- **O teste prepara e limpa os próprios dados**, direto no MySQL:
  - antes, cria um usuário técnico e um token, gravado como o Sanctum grava (só o
    SHA-256 do segredo vai para o banco);
  - depois, apaga a compra, o cliente e os produtos com o prefixo `E2E-`, o token,
    o usuário e o cache dos indicadores.

  Assim os dados de demonstração não mudam, e o teste não depende de gerar o
  token à mão (`api:gerar-token`), o que exigiria um script diferente por shell.
- **No CI**, um terceiro job sobe o ambiente com `docker compose up --wait` e
  roda o mesmo comando. Se falhar, os logs da API e o relatório do Playwright
  ficam disponíveis no GitHub.
- O Vite passa a aceitar o nome `frontend` (`server.allowedHosts`), porque o
  navegador do teste acessa o painel pelo nome do serviço na rede do Docker.

## Consequências

- O fluxo principal fica protegido contra regressões que os testes isolados não
  pegam (proxy, rotas, cache, formatação na tela).
- O job de ponta a ponta é o mais lento do CI (alguns minutos, por montar o
  ambiente inteiro); os outros dois continuam rodando em paralelo.
- A preparação conhece duas tabelas do Laravel (`users` e `personal_access_tokens`):
  se o formato do token do Sanctum mudar, o `e2e/apoio/preparar.ts` muda junto.
- Localmente, o teste grava no banco de desenvolvimento enquanto roda; se for
  interrompido no meio, a próxima execução apaga o que sobrou.
