import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { Compra, RespostaPaginada } from '../api/tipos'
import { renderizarPagina, semEspacoEspecial, simularApi, urlChamada } from '../testes/renderizar'
import { Compras } from './Compras'

const compra: Compra = {
  id: 1,
  codigo_referencia: 'PED-1001',
  valor_total: '250.00',
  valor_desconto: '20.00',
  valor_final: '230.00',
  data_compra: '2026-12-15T10:30:00-03:00',
  observacoes: null,
  origem: 'api',
  cliente: { id: 1, nome: 'Maria Souza', email: 'maria@exemplo.com', cpf: '52998224725', cidade: 'Niterói', uf: 'RJ' },
  produtos: [],
  criado_em: null,
}

const resposta: RespostaPaginada<Compra> = {
  data: [compra],
  meta: { current_page: 1, last_page: 1, per_page: 15, total: 1, from: 1, to: 1 },
}

describe('Compras', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('lista as compras com CPF formatado e desconto negativo', async () => {
    simularApi(() => Response.json(resposta))
    renderizarPagina(<Compras />, '/compras')

    expect(await screen.findByRole('button', { name: 'PED-1001' })).toBeInTheDocument()
    expect(screen.getByText('529.982.247-25')).toBeInTheDocument()

    const desconto = screen.getByRole('cell', { name: /20,00/ })
    expect(desconto).toHaveClass('desconto')
    expect(semEspacoEspecial(desconto.textContent)).toBe('-R$ 20,00')
  })

  it('ordena pela coluna clicada e inverte a direção no segundo clique', async () => {
    const fetch = simularApi(() => Response.json(resposta))
    renderizarPagina(<Compras />, '/compras')

    const cabecalho = await screen.findByRole('button', { name: /Valor pago/ })
    await userEvent.click(cabecalho)
    await waitFor(() => expect(urlChamada(fetch, fetch.mock.calls.length - 1).searchParams.get('ordenar_por')).toBe('valor_final'))
    expect(urlChamada(fetch, fetch.mock.calls.length - 1).searchParams.get('direcao')).toBe('desc')

    await userEvent.click(screen.getByRole('button', { name: /Valor pago/ }))
    await waitFor(() => expect(urlChamada(fetch, fetch.mock.calls.length - 1).searchParams.get('direcao')).toBe('asc'))
    expect(screen.getByRole('columnheader', { name: /Valor pago/ })).toHaveAttribute('aria-sort', 'ascending')
  })

  it('avisa quando nenhuma compra corresponde aos filtros', async () => {
    simularApi(() => Response.json({ ...resposta, data: [], meta: { ...resposta.meta, total: 0, from: null, to: null } }))
    renderizarPagina(<Compras />, '/compras?busca=inexistente')

    expect(await screen.findByText('Nenhuma compra corresponde aos filtros selecionados.')).toBeInTheDocument()
  })
})
