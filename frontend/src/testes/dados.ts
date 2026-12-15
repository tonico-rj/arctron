import type { Indicadores } from '../api/tipos'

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
    { cliente: { id: 1, nome: 'Maria Souza', cidade: 'Niterói', uf: 'RJ' }, quantidade_compras: 2, soma_valor_total: '1000.00', soma_valor_final: '900.00', media_valor_final: '450.00' },
    { cliente: { id: 2, nome: 'João Lima', cidade: null, uf: null }, quantidade_compras: 1, soma_valor_total: '500.00', soma_valor_final: '500.00', media_valor_final: '500.00' },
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
