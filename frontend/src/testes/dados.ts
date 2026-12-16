import type { ClientesInativos, Indicadores, ListaTotais, TotalCliente } from '../api/tipos'

/** Resposta de /api/indicadores usada nos testes de tela */
export const indicadoresExemplo: Indicadores = {
  compras: {
    quantidade: 3,
    quantidade_clientes: 2,
    quantidade_com_desconto: 1,
    soma_valor_total: '1500.00',
    media_valor_total: '500.00',
    soma_valor_desconto: '100.00',
    media_valor_desconto: '33.33',
    percentual_desconto: '6.67',
    soma_valor_final: '1400.00',
    media_valor_final: '466.67',
    media_valor_final_por_cliente: '700.00',
  },
  produtos: {
    quantidade_produtos_distintos: 2,
    quantidade_vendida: 5,
    soma_valor_total: '1500.00',
    valor_medio_unitario: '300.00',
  },
  por_cliente: [
    { cliente: { id: 1, nome: 'Maria Souza', cidade: 'Niterói', uf: 'RJ' }, quantidade_compras: 2, soma_valor_total: '1000.00', soma_valor_desconto: '100.00', soma_valor_final: '900.00', media_valor_final: '450.00' },
    { cliente: { id: 2, nome: 'João Lima', cidade: null, uf: null }, quantidade_compras: 1, soma_valor_total: '500.00', soma_valor_desconto: '0.00', soma_valor_final: '500.00', media_valor_final: '500.00' },
  ],
  por_produto: [
    { produto: { id: 1, nome: 'Camiseta' }, quantidade_compras: 2, quantidade_vendida: 4, soma_valor_total: '1000.00', media_valor_por_compra: '500.00', valor_medio_unitario: '250.00' },
    { produto: { id: 2, nome: 'Boné' }, quantidade_compras: 1, quantidade_vendida: 1, soma_valor_total: '500.00', media_valor_por_compra: '500.00', valor_medio_unitario: '500.00' },
  ],
  por_uf: [
    { uf: 'RJ', quantidade_compras: 2, soma_valor_final: '900.00' },
    { uf: null, quantidade_compras: 1, soma_valor_final: '500.00' },
  ],
  por_mes: [
    { mes: '2026-11', quantidade_compras: 1, soma_valor_total: '500.00', soma_valor_desconto: '0.00', soma_valor_final: '500.00' },
    { mes: '2026-12', quantidade_compras: 2, soma_valor_total: '1000.00', soma_valor_desconto: '100.00', soma_valor_final: '900.00' },
  ],
}

/** Resposta de /api/indicadores/clientes-inativos usada nos testes de tela */
export const clientesInativosExemplo: ClientesInativos = {
  data: {
    referencia: '2026-12-15',
    faixas: [
      { faixa: 'ate_30', rotulo: 'Até 30 dias', quantidade_clientes: 2, soma_valor_final: '900.00' },
      { faixa: 'de_31_a_60', rotulo: '31 a 60 dias', quantidade_clientes: 1, soma_valor_final: '300.00' },
      { faixa: 'de_61_a_90', rotulo: '61 a 90 dias', quantidade_clientes: 0, soma_valor_final: '0.00' },
      { faixa: 'mais_de_90', rotulo: 'Mais de 90 dias', quantidade_clientes: 1, soma_valor_final: '500.00' },
    ],
    clientes: [
      {
        cliente: { id: 2, nome: 'João Lima', email: 'joao@exemplo.com', cidade: null, uf: null },
        ultima_compra: '2026-08-20T10:00:00-03:00',
        dias_sem_comprar: 117,
        faixa: 'mais_de_90',
        quantidade_compras: 1,
        soma_valor_final: '500.00',
      },
      {
        cliente: { id: 1, nome: 'Maria Souza', email: 'maria@exemplo.com', cidade: 'Niterói', uf: 'RJ' },
        ultima_compra: '2026-12-02T10:00:00-03:00',
        dias_sem_comprar: 13,
        faixa: 'ate_30',
        quantidade_compras: 2,
        soma_valor_final: '900.00',
      },
    ],
  },
  meta: { current_page: 1, per_page: 10, total: 4, last_page: 1 },
}

/** Responde cada rota do painel com os dados de exemplo */
/** Resposta de /api/indicadores/clientes: 2 páginas de 10 */
export function totaisClientesExemplo(pagina: number): ListaTotais<TotalCliente> {
  const linhas = Array.from({ length: pagina === 1 ? 10 : 2 }, (_, indice) => {
    const posicao = (pagina - 1) * 10 + indice + 1
    return {
      ...indicadoresExemplo.por_cliente[0],
      cliente: { id: posicao, nome: `Cliente ${posicao}`, cidade: null, uf: null },
    }
  })
  return { data: linhas, meta: { current_page: pagina, per_page: 10, total: 12, last_page: 2 } }
}

export function respostaDoPainel(url: URL): Response {
  if (url.pathname.endsWith('/clientes-inativos')) return Response.json(clientesInativosExemplo)
  if (url.pathname.endsWith('/indicadores/clientes')) {
    return Response.json(totaisClientesExemplo(Number(url.searchParams.get('page') ?? 1)))
  }
  if (url.pathname.endsWith('/indicadores/produtos')) {
    return Response.json({
      data: indicadoresExemplo.por_produto,
      meta: { current_page: 1, per_page: 10, total: 2, last_page: 1 },
    })
  }
  return Response.json({ data: indicadoresExemplo })
}
