import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import type { Compra } from '../api/tipos'
import { TabelaCompras } from './TabelaCompras'

const compra = {
  id: 7,
  codigo_referencia: 'PED-7',
  data_compra: '2026-12-10T14:30:00-03:00',
  origem: 'woocommerce',
  valor_total: '200.00',
  valor_desconto: '20.00',
  valor_final: '180.00',
  cliente: { id: 1, nome: 'Maria Souza', cpf: '52998224725', uf: 'RJ' },
} as unknown as Compra

describe('TabelaCompras', () => {
  it('marca a coluna que ordena e avisa qual coluna foi clicada', async () => {
    const aoOrdenar = vi.fn()
    render(
      <TabelaCompras
        compras={[compra]}
        ordenacao={{ ordenar_por: 'valor_total', direcao: 'asc' }}
        aoOrdenar={aoOrdenar}
        aoAbrirCompra={() => {}}
      />,
    )

    expect(screen.getByRole('columnheader', { name: /Valor total/ })).toHaveAttribute('aria-sort', 'ascending')
    expect(screen.getByRole('columnheader', { name: /Data/ })).toHaveAttribute('aria-sort', 'none')

    await userEvent.click(screen.getByRole('button', { name: /Valor pago/ }))
    expect(aoOrdenar).toHaveBeenCalledWith('valor_final')
  })

  it('abre o detalhe pelo código e mostra o desconto negativo', async () => {
    const aoAbrirCompra = vi.fn()
    render(
      <TabelaCompras
        compras={[compra]}
        ordenacao={{ ordenar_por: 'data_compra', direcao: 'desc' }}
        aoOrdenar={() => {}}
        aoAbrirCompra={aoAbrirCompra}
      />,
    )

    expect(screen.getByRole('row', { name: /PED-7/ })).toHaveTextContent('WooCommerce')
    expect(screen.getByText(/-R\$\s20,00/)).toHaveClass('desconto')

    await userEvent.click(screen.getByRole('button', { name: 'PED-7' }))
    expect(aoAbrirCompra).toHaveBeenCalledWith(7)
  })
})
