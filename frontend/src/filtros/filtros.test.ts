import { describe, expect, it } from 'vitest'
import { FILTROS_VAZIOS, contarFiltrosAvancados, filtrosParaApi, filtrosParaUrl, lerFiltros } from './filtros'

// 15/12/2026, horário local
const hoje = new Date(2026, 11, 15)

describe('filtros', () => {
  it('lê os filtros da URL e ignora período desconhecido', () => {
    const filtros = lerFiltros(new URLSearchParams('uf=RJ&periodo=invalido&outro=x'))
    expect(filtros.uf).toBe('RJ')
    expect(filtros.periodo).toBe('tudo')
  })

  it('grava na URL somente o que difere do padrão', () => {
    const parametros = filtrosParaUrl({ ...FILTROS_VAZIOS, busca: 'maria' })
    expect(parametros.toString()).toBe('busca=maria')
  })

  it.each([
    ['30d', '2026-11-16'],
    ['90d', '2026-09-17'],
    ['mes', '2026-12-01'],
    ['ano', '2026-01-01'],
  ] as const)('converte o período %s em datas para a API', (periodo, inicio) => {
    const parametros = filtrosParaApi({ ...FILTROS_VAZIOS, periodo }, hoje)
    expect(parametros.get('data_inicio')).toBe(inicio)
    expect(parametros.get('data_fim')).toBe('2026-12-15')
    expect(parametros.has('periodo')).toBe(false)
  })

  it('usa as datas digitadas no período personalizado', () => {
    const parametros = filtrosParaApi(
      { ...FILTROS_VAZIOS, periodo: 'personalizado', data_inicio: '2026-01-10', data_fim: '' },
      hoje,
    )
    expect(parametros.toString()).toBe('data_inicio=2026-01-10')
  })

  it('descarta campos vazios e remove espaços', () => {
    const parametros = filtrosParaApi({ ...FILTROS_VAZIOS, busca: '  maria ', uf: '' }, hoje)
    expect(parametros.toString()).toBe('busca=maria')
  })

  it('conta só os filtros avançados preenchidos', () => {
    expect(contarFiltrosAvancados({ ...FILTROS_VAZIOS, busca: 'x', cliente_cpf: '529', valor_minimo: '10' })).toBe(2)
  })
})
