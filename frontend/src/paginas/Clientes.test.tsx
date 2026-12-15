import { screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { clientesInativosExemplo } from '../testes/dados'
import { renderizarPagina, simularApi, urlChamada } from '../testes/renderizar'
import { Clientes } from './Clientes'

describe('Clientes', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('repassa a busca e o estado da URL, mas não o período', async () => {
    const fetch = simularApi(() => Response.json(clientesInativosExemplo))
    renderizarPagina(<Clientes />, '/clientes?busca=maria&uf=RJ&periodo=30d')

    await screen.findByRole('table')
    const url = urlChamada(fetch, 0)
    expect(url.pathname).toBe('/api/indicadores/clientes-inativos')
    expect(url.searchParams.get('busca')).toBe('maria')
    expect(url.searchParams.get('uf')).toBe('RJ')
    expect(url.searchParams.has('data_inicio')).toBe(false)
  })
})
