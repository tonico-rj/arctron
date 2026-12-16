// Converte as linhas de totais (por cliente e por produto) em itens dos
// componentes de ranking: as mesmas funções servem ao painel e à lista completa.
import type { Indicadores, TotalCliente, TotalProduto } from '../api/tipos'
import type { ItemRanking } from '../componentes/RankingBarras'
import { formatarInteiro, formatarMoeda } from '../formatacao'

function plural(quantidade: number, singular: string, plural: string): string {
  return `${formatarInteiro(quantidade)} ${quantidade === 1 ? singular : plural}`
}

export function itemCliente(linha: TotalCliente): ItemRanking {
  return {
    chave: String(linha.cliente.id),
    rotulo: linha.cliente.nome,
    complemento: [linha.cliente.cidade, linha.cliente.uf].filter(Boolean).join(' - ') || undefined,
    valor: Number(linha.soma_valor_final),
    valorFormatado: formatarMoeda(linha.soma_valor_final),
    detalhes: [
      ['Compras', formatarInteiro(linha.quantidade_compras)],
      ['Ticket médio', formatarMoeda(linha.media_valor_final)],
      ['Valor bruto', formatarMoeda(linha.soma_valor_total)],
    ],
  }
}

export function itemProduto(linha: TotalProduto): ItemRanking {
  return {
    chave: String(linha.produto.id),
    rotulo: linha.produto.nome,
    complemento: `${plural(linha.quantidade_vendida, 'un.', 'un.')} em ${plural(linha.quantidade_compras, 'compra', 'compras')}`,
    valor: Number(linha.soma_valor_total),
    valorFormatado: formatarMoeda(linha.soma_valor_total),
    detalhes: [
      ['Unidades', formatarInteiro(linha.quantidade_vendida)],
      ['Preço médio', formatarMoeda(linha.valor_medio_unitario)],
      ['Média por compra', formatarMoeda(linha.media_valor_por_compra)],
    ],
  }
}

export function rankingClientes(indicadores: Indicadores): ItemRanking[] {
  return indicadores.por_cliente.map(itemCliente)
}

export function rankingProdutos(indicadores: Indicadores): ItemRanking[] {
  return indicadores.por_produto.map(itemProduto)
}
