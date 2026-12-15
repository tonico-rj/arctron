import type { Indicadores } from '../../api/tipos'

export const NOMES_ESTADOS: Record<string, string> = {
  AC: 'Acre',
  AL: 'Alagoas',
  AM: 'Amazonas',
  AP: 'Amapá',
  BA: 'Bahia',
  CE: 'Ceará',
  DF: 'Distrito Federal',
  ES: 'Espírito Santo',
  GO: 'Goiás',
  MA: 'Maranhão',
  MG: 'Minas Gerais',
  MS: 'Mato Grosso do Sul',
  MT: 'Mato Grosso',
  PA: 'Pará',
  PB: 'Paraíba',
  PE: 'Pernambuco',
  PI: 'Piauí',
  PR: 'Paraná',
  RJ: 'Rio de Janeiro',
  RN: 'Rio Grande do Norte',
  RO: 'Rondônia',
  RR: 'Roraima',
  RS: 'Rio Grande do Sul',
  SC: 'Santa Catarina',
  SE: 'Sergipe',
  SP: 'São Paulo',
  TO: 'Tocantins',
}

export const QUANTIDADE_FAIXAS = 5

/**
 * Limites superiores das faixas de cor do mapa, por quantil: cada faixa
 * recebe aproximadamente o mesmo número de estados. Com valores concentrados
 * (um estado vendendo muito mais), faixas de largura igual deixariam quase
 * todos os estados na mesma cor.
 */
export function limitesDasFaixas(valores: number[], faixas = QUANTIDADE_FAIXAS): number[] {
  const ordenados = valores.filter((valor) => valor > 0).sort((a, b) => a - b)
  if (ordenados.length === 0) return []

  const limites: number[] = []
  for (let faixa = 1; faixa <= faixas; faixa++) {
    const indice = Math.ceil((faixa / faixas) * ordenados.length) - 1
    const limite = ordenados[Math.max(0, indice)]
    // Poucos estados: faixas repetidas viram uma só
    if (limites.at(-1) !== limite) limites.push(limite)
  }
  return limites
}

/** Índice da faixa (0 = menor) ou null para estado sem vendas */
export function faixaDoValor(valor: number, limites: number[]): number | null {
  if (valor <= 0) return null
  const indice = limites.findIndex((limite) => valor <= limite)
  return indice === -1 ? limites.length - 1 : indice
}

export interface LinhaEstado {
  uf: string | null
  nome: string
  quantidade: number
  valor: number
  percentual: number
}

/** Linhas da tabela por estado, da maior venda para a menor */
export function montarLinhas(porUf: Indicadores['por_uf'], total: number): LinhaEstado[] {
  return porUf
    .map((linha) => {
      const valor = Number(linha.soma_valor_final)
      return {
        uf: linha.uf,
        nome: linha.uf ? (NOMES_ESTADOS[linha.uf] ?? linha.uf) : 'Não informado',
        quantidade: linha.quantidade_compras,
        valor,
        percentual: total > 0 ? valor / total : 0,
      }
    })
    .sort((a, b) => b.valor - a.valor)
}
