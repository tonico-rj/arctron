// Converte os blocos de /api/indicadores em itens do componente RankingBarras.
import type { Indicadores } from '../api/tipos'
import type { ItemRanking } from '../componentes/RankingBarras'
import { formatarInteiro, formatarMoeda } from '../formatacao'

function plural(quantidade: number, singular: string, plural: string): string {
  return `${formatarInteiro(quantidade)} ${quantidade === 1 ? singular : plural}`
}

export function rankingClientes(indicadores: Indicadores): ItemRanking[] {
  return indicadores.por_cliente.map((linha) => ({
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
  }))
}

export function rankingProdutos(indicadores: Indicadores): ItemRanking[] {
  return indicadores.por_produto.map((linha) => ({
    chave: String(linha.produto.id),
    rotulo: linha.produto.nome,
    complemento: `${plural(linha.quantidade_vendida, 'unidade', 'unidades')} em ${plural(linha.quantidade_compras, 'compra', 'compras')}`,
    valor: Number(linha.soma_valor_total),
    valorFormatado: formatarMoeda(linha.soma_valor_total),
    detalhes: [
      ['Unidades', formatarInteiro(linha.quantidade_vendida)],
      ['Preço médio', formatarMoeda(linha.valor_medio_unitario)],
      ['Média por compra', formatarMoeda(linha.media_valor_por_compra)],
    ],
  }))
}

export function rankingEstados(indicadores: Indicadores): ItemRanking[] {
  return indicadores.por_uf.map((linha) => ({
    chave: linha.uf ?? 'nao-informado',
    rotulo: linha.uf ?? 'Não informado',
    valor: Number(linha.soma_valor_final),
    valorFormatado: formatarMoeda(linha.soma_valor_final),
    detalhes: [['Compras', formatarInteiro(linha.quantidade_compras)]],
  }))
}
