import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { indicadoresExemplo } from '../../testes/dados'
import { VendasPorEstado } from './VendasPorEstado'

function renderizar() {
  render(<VendasPorEstado porUf={indicadoresExemplo.por_uf} totalValorPago={indicadoresExemplo.compras.soma_valor_final} />)
}

describe('VendasPorEstado', () => {
  it('desenha os 27 estados, inclusive os sem vendas', () => {
    renderizar()
    const mapa = screen.getByRole('group', { name: /Mapa do Brasil/ })
    expect(within(mapa).getAllByRole('button')).toHaveLength(27)
    expect(screen.getByRole('button', { name: 'São Paulo: sem vendas' })).toBeInTheDocument()
  })

  it('lista os totais por UF, inclusive compras sem estado informado', () => {
    renderizar()
    const linhas = screen.getAllByRole('row').slice(1)
    expect(linhas.map((linha) => linha.textContent)).toEqual([
      expect.stringContaining('Rio de Janeiro'),
      expect.stringContaining('Não informado'),
    ])
  })

  it('selecionar o estado no mapa destaca a linha na tabela', async () => {
    renderizar()
    const rio = screen.getByRole('button', { name: /^Rio de Janeiro:/ })

    await userEvent.click(rio)
    expect(rio).toHaveAttribute('aria-pressed', 'true')
    expect(screen.getByRole('row', { name: /Rio de Janeiro/ })).toHaveAttribute('aria-selected', 'true')

    await userEvent.click(rio)
    expect(rio).toHaveAttribute('aria-pressed', 'false')
  })
})
