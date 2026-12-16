// Hooks de acesso aos dados (TanStack Query: cache, nova tentativa e
// "manter os dados anteriores" enquanto um novo filtro carrega).

import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { filtrosParaApi, type Filtros } from '../filtros/filtros'
import { buscarJson } from './cliente'
import type {
  ClientesInativos,
  Compra,
  FaixaInatividade,
  Indicadores,
  ListaTotais,
  RespostaPaginada,
  TotalCliente,
  TotalProduto,
} from './tipos'

export function useIndicadores(filtros: Filtros) {
  const parametros = filtrosParaApi(filtros)
  parametros.set('limite', '10')

  return useQuery({
    queryKey: ['indicadores', parametros.toString()],
    queryFn: () => buscarJson<{ data: Indicadores }>('/indicadores', parametros).then((r) => r.data),
    // Ao trocar o filtro, o painel continua exibindo os números anteriores
    // (esmaecidos) até os novos chegarem, sem "piscar" a tela
    placeholderData: keepPreviousData,
  })
}

export interface OrdenacaoCompras {
  ordenar_por: 'data_compra' | 'valor_total' | 'valor_final' | 'codigo_referencia'
  direcao: 'asc' | 'desc'
}

export function useCompras(filtros: Filtros, ordenacao: OrdenacaoCompras, pagina: number) {
  const parametros = filtrosParaApi(filtros)
  parametros.set('ordenar_por', ordenacao.ordenar_por)
  parametros.set('direcao', ordenacao.direcao)
  parametros.set('page', String(pagina))
  parametros.set('por_pagina', '15')

  return useQuery({
    queryKey: ['compras', parametros.toString()],
    queryFn: () => buscarJson<RespostaPaginada<Compra>>('/compras', parametros),
    placeholderData: keepPreviousData,
  })
}

export function useCompra(id: number | null) {
  return useQuery({
    queryKey: ['compra', id],
    queryFn: () => buscarJson<{ data: Compra }>(`/compras/${id}`).then((r) => r.data),
    enabled: id !== null,
  })
}

/**
 * Clientes por dias desde a última compra. Valem a busca e o estado; o
 * período não se aplica (a última compra é sempre a mais recente).
 */
export function useClientesInativos(uf: string, busca: string, faixa: FaixaInatividade | null, pagina: number) {
  const parametros = new URLSearchParams({ page: String(pagina), por_pagina: '10' })
  if (uf) parametros.set('uf', uf)
  if (busca.trim()) parametros.set('busca', busca.trim())
  if (faixa) parametros.set('faixa', faixa)

  return useQuery({
    queryKey: ['clientes-inativos', parametros.toString()],
    queryFn: () => buscarJson<ClientesInativos>('/indicadores/clientes-inativos', parametros),
    placeholderData: keepPreviousData,
  })
}

export type TipoTotais = 'clientes' | 'produtos'

interface LinhasTotais {
  clientes: TotalCliente
  produtos: TotalProduto
}

/**
 * Lista completa e paginada dos totais por cliente ou por produto, com os
 * mesmos filtros do painel. Só consulta a API quando a lista está aberta.
 */
export function useTotais<T extends TipoTotais>(tipo: T, filtros: Filtros, pagina: number, ativo: boolean) {
  const parametros = filtrosParaApi(filtros)
  parametros.set('page', String(pagina))
  parametros.set('por_pagina', '10')

  return useQuery({
    queryKey: ['totais', tipo, parametros.toString()],
    queryFn: () => buscarJson<ListaTotais<LinhasTotais[T]>>(`/indicadores/${tipo}`, parametros),
    enabled: ativo,
    // Mantém a página anterior enquanto a próxima carrega, mas nunca mostra
    // linhas de clientes na lista de produtos (ou o contrário)
    placeholderData: (anterior, consultaAnterior) => (consultaAnterior?.queryKey[1] === tipo ? anterior : undefined),
  })
}
