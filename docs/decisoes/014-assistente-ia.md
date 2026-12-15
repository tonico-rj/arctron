# 014 — Assistente de IA sobre as vendas

## Contexto

O painel ganhou uma aba **Assistente**, em que o usuário pergunta em português
("quanto vendemos este mês?", "quem está há mais de 90 dias sem comprar?") e
recebe a resposta com os dados do sistema. É um projeto de demonstração: o
provedor precisava ter plano gratuito.

## Decisão

- **Provedor: Gemini** (Google AI Studio), pela API REST `generateContent` com
  *function calling*, chamada pelo cliente HTTP do Laravel (sem SDK). Modelo
  configurável em `GEMINI_MODELO` (padrão `gemini-3.5-flash-lite`).
- **Provedor trocável:** a interface `App\Assistente\ProvedorAssistente` isola o
  formato da API; `ASSISTENTE_PROVEDOR` escolhe a implementação, como a fila
  (decisão 001). Para usar outro modelo (ex.: Claude), basta outra classe.
- **A IA nunca escreve SQL.** Ela só chama três ferramentas de leitura
  (`App\Assistente\FerramentasVendas`), que reaproveitam as classes do painel:
  - `consultar_indicadores` -> `CalcularIndicadores`
  - `buscar_compras` -> `ConsultarCompras`
  - `clientes_sem_comprar` -> `ConsultarClientesInativos`

  Os argumentos são validados com as mesmas regras da API; argumentos inválidos
  voltam ao modelo como `{erro}` para ele corrigir a chamada. As contas continuam
  em SQL: o modelo é orientado a usar os totais prontos, não a somar listas.
- **Dados pessoais:** os resultados enviados ao provedor não têm CPF nem e-mail.
  A busca por CPF/e-mail funciona, mas o filtro roda no banco.
- **Sem estado no servidor:** o frontend envia as últimas 10 mensagens em
  `historico`; a conversa fica no `sessionStorage` da aba do navegador.
- **Proteções**, porque o painel não tem login e cada pergunta consome cota:
  10 perguntas por minuto por IP, pergunta de até 500 caracteres, histórico de
  até 20 mensagens e no máximo 5 rodadas de ferramentas por pergunta.
- **Falhas:** 500/503 do provedor (comuns no plano gratuito em picos) são
  repetidos até 3 vezes; 429 (cota) não. Toda falha vira `503` com mensagem em
  português; o detalhe vai para o log.
- O conteúdo devolvido pelo modelo é reenviado sem alterações na rodada
  seguinte, porque o Gemini exige de volta o `thoughtSignature` das partes.
- A data de hoje entra nas instruções, para o modelo resolver "este mês" e
  "últimos 30 dias". As instruções também dizem que textos vindos dos dados
  (nomes, observações) não são ordens: defesa básica contra *prompt injection*.
- O frontend exibe a resposta com uma formatação mínima (parágrafos, listas e
  negrito) gerando elementos React, nunca HTML vindo da IA.

## Consequências

- Sem `GEMINI_API_KEY`, a aba avisa que o assistente não está configurado e o
  resto do sistema funciona normalmente.
- No plano gratuito, o Google pode usar as perguntas e respostas para melhorar
  seus produtos. Aceitável com os dados fictícios da demonstração; em produção,
  usar plano pago ou outro provedor.
- Os testes simulam o Gemini (`Http::fake`): conferem o ciclo de ferramentas, o
  que é enviado (sem CPF/e-mail) e o tratamento de erros, sem custo nem rede.
- O ranking por cliente de `GET /api/indicadores` ganhou `soma_valor_desconto`,
  para o assistente responder descontos por cliente sem somar compras.
