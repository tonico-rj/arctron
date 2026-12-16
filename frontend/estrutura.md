# Estrutura do frontend

Mapa dos arquivos e dos componentes React do painel (`frontend/src`). O frontend usa
React 19, TypeScript, Vite, React Router e React Query. Cada arquivo de componente tem
o teste ao lado (`*.test.tsx`).

## Árvore de arquivos

```
src/
├── main.tsx                  ponto de entrada: React Query + Router
├── App.tsx                   casca: topo, abas, rotas
├── paginas/                  uma por aba
│   ├── Painel.tsx            cartões, gráficos, rankings e mapa
│   ├── Compras.tsx           tabela de compras, ordenação, paginação
│   ├── Clientes.tsx          só repassa os filtros a ClientesInativos
│   ├── Assistente.tsx        chat com a IA
│   ├── rankings.ts           monta os itens dos rankings (função pura)
│   └── sugestoesAssistente.ts
├── componentes/
│   ├── CartaoGrafico.tsx     cartão com alternância Gráfico/Tabela
│   ├── CartaoRanking.tsx     ranking com "Mostrar todos" (+ TabelaRanking)
│   ├── ListaCompletaTotais.tsx  janela com todos os clientes ou produtos, paginada
│   ├── Paginacao.tsx         botões Anterior/Próxima
│   ├── RankingBarras.tsx     barras horizontais do ranking
│   ├── CartoesIndicadores.tsx  linha de totais (+ Indicador)
│   ├── GraficoEvolucaoMensal.tsx  barras empilhadas (+ DicaMes, TabelaEvolucaoMensal)
│   ├── ClientesInativos.tsx  faixas de 30/60/90 dias + lista
│   ├── DetalheCompra.tsx     janela modal (<dialog> nativo)
│   ├── EstadoCarregamento.tsx  erro e "tentar novamente"
│   ├── StatusApi.tsx         selo "API conectada" do topo
│   ├── TextoFormatado.tsx    texto da IA, formatado com segurança
│   └── mapa/
│       ├── VendasPorEstado.tsx  mapa + tabela por UF (+ Legenda)
│       ├── contornosEstados.ts  desenho SVG dos estados
│       └── estados.ts           nomes e faixas de cor
├── filtros/
│   ├── BarraFiltros.tsx      filtros do topo (+ CampoTextoFiltro)
│   ├── useFiltros.ts         filtros na URL; useValorAtrasado (debounce)
│   └── filtros.ts            URL ⇄ filtros ⇄ parâmetros da API
├── api/                      hooks do React Query e tipos
│   ├── consultas.ts          useIndicadores, useCompras, useCompra, useClientesInativos, useTotais
│   ├── assistente.ts         useSituacaoAssistente, usePerguntarAssistente
│   └── saude.ts, cliente.ts, tipos.ts
├── formatacao.ts             toda formatação pt-BR (moeda, data, CPF)
└── testes/                   utilitários dos testes (renderizar, dados, preparar)
```

## Quem renderiza quem

```
App
├── StatusApi
├── BarraFiltros ─ CampoTextoFiltro      (some na aba Assistente)
└── Rotas
    ├── Painel
    │   ├── CartoesIndicadores ─ Indicador
    │   ├── CartaoGrafico ─ GraficoEvolucaoMensal / TabelaEvolucaoMensal
    │   ├── CartaoRanking ×2 ─ CartaoGrafico ─ RankingBarras / TabelaRanking
    │   ├── VendasPorEstado ─ Legenda
    │   ├── ListaCompletaTotais ─ TabelaRanking, Paginacao
    │   └── EstadoCarregamento
    ├── Compras ─ DetalheCompra, EstadoCarregamento
    ├── Clientes ─ ClientesInativos ─ EstadoCarregamento
    └── Assistente ─ TextoFormatado
```

## Hooks

São 10 hooks próprios: 8 em `api/` (todos sobre o React Query) e 2 em `filtros/`.

| Hook | Para quê |
|------|----------|
| `useIndicadores`, `useCompras`, `useCompra`, `useClientesInativos`, `useTotais` | consultas à API, com os filtros da URL |
| `useSituacaoAssistente`, `usePerguntarAssistente` | estado do assistente e envio de perguntas |
| `useSaude` | selo de conexão da API no topo |
| `useFiltros` | lê e grava os filtros na URL |
| `useValorAtrasado` | atrasa a busca enquanto a pessoa digita (debounce) |

## Candidatos a extração em componentes

Pontos que ainda estão dentro de uma página ou de um componente maior:

1. **`Compras.tsx`** (157 linhas): a tabela, o cabeçalho ordenável e a paginação
   ("Anterior/Próxima") estão inline; a paginação já existe como `Paginacao`, usada
   na lista completa dos rankings.
2. **`Assistente.tsx`** (183 linhas): a mensagem, a lista de sugestões, o formulário com a
   caixa de texto e o cabeçalho da conversa estão inline.
3. **`ClientesInativos.tsx`** (168 linhas): a barra de faixas e a lista são partes do
   mesmo componente.
4. **`Painel.tsx`**: o cartão "Vendas por estado" repete à mão o HTML do `CartaoGrafico`,
   em vez de reaproveitá-lo.
5. **Tabelas**: a classe `tabela-simples` aparece em 5 componentes (ranking, evolução
   mensal, mapa, detalhe da compra e clientes inativos), mas não existe um componente
   `Tabela` em comum.
6. **`BarraFiltros.tsx`** (169 linhas): junta o período, o estado, a busca e o bloco
   "Mais filtros" num só componente.
