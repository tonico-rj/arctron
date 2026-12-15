import { screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { respostaDoPainel } from '../testes/dados'
import { renderizarPagina, semEspacoEspecial, simularApi, urlChamada } from '../testes/renderizar'
import { Painel } from './Painel'

describe('Painel', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('mostra os indicadores com o desconto negativo e em destaque', async () => {
    simularApi(respostaDoPainel)
    renderizarPagina(<Painel />)

    const destaque = await screen.findByRole('region', { name: 'Valor pago' })
    expect(semEspacoEspecial(destaque.textContent)).toContain('R$ 1.400,00')

    const descontos = screen.getByRole('region', { name: 'Descontos' })
    const valor = within(descontos).getByText(
      (_, elemento) => elemento?.className === 'desconto' && elemento.parentElement?.className === 'indicador__valor',
    )
    expect(semEspacoEspecial(valor.textContent)).toBe('-R$ 100,00')
    expect(descontos).toHaveTextContent('6,7% do valor bruto')
  })

  it('mostra o valor por mês com a legenda de valor pago e desconto', async () => {
    simularApi(respostaDoPainel)
    renderizarPagina(<Painel />)

    const legenda = await screen.findByRole('list', { name: 'Legenda' })
    expect(legenda).toHaveTextContent('Valor pago')
    expect(legenda).toHaveTextContent('Desconto')
  })

  it('repassa os filtros da URL para a API', async () => {
    const fetch = simularApi(respostaDoPainel)
    renderizarPagina(<Painel />, '/?uf=RJ&busca=maria')

    await screen.findByRole('region', { name: 'Valor pago' })
    const url = urlChamada(fetch, 0)
    expect(url.pathname).toBe('/api/indicadores')
    expect(url.searchParams.get('uf')).toBe('RJ')
    expect(url.searchParams.get('busca')).toBe('maria')
  })

  it('exibe a mensagem de erro da API', async () => {
    simularApi(() => Response.json({ message: 'O campo uf é inválido.' }, { status: 422 }))
    renderizarPagina(<Painel />, '/?uf=XX')

    expect(await screen.findByRole('alert')).toHaveTextContent('O campo uf é inválido.')
  })
})
