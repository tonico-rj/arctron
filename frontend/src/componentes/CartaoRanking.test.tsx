import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { CartaoRanking } from './CartaoRanking'
import type { ItemRanking } from './RankingBarras'

const itens: ItemRanking[] = Array.from({ length: 8 }, (_, indice) => ({
  chave: String(indice),
  rotulo: `Cliente ${indice + 1}`,
  valor: 100 - indice,
  valorFormatado: `R$ ${100 - indice},00`,
}))

function renderizar(lista = itens) {
  render(<CartaoRanking titulo="Clientes" subtitulo="Pelo valor pago" itens={lista} cabecalho="Cliente" medida="Valor pago" />)
}

describe('CartaoRanking', () => {
  it('mostra os 5 maiores e expande para todos', async () => {
    renderizar()
    expect(screen.getAllByTestId('barra')).toHaveLength(5)

    await userEvent.click(screen.getByRole('button', { name: 'Mostrar todos (8)' }))
    expect(screen.getAllByTestId('barra')).toHaveLength(8)

    await userEvent.click(screen.getByRole('button', { name: 'Mostrar só os 5 maiores' }))
    expect(screen.getAllByTestId('barra')).toHaveLength(5)
  })

  it('mantém a quantidade de linhas ao alternar para a tabela', async () => {
    renderizar()
    await userEvent.click(screen.getByRole('button', { name: 'Mostrar todos (8)' }))
    await userEvent.click(screen.getByRole('button', { name: 'Tabela' }))

    // cabeçalho + 8 linhas
    expect(screen.getAllByRole('row')).toHaveLength(9)
  })

  it('não exibe o botão quando já cabem todos', () => {
    renderizar(itens.slice(0, 5))
    expect(screen.queryByRole('button', { name: /Mostrar todos/ })).not.toBeInTheDocument()
  })

  it('mostra "Ver lista completa" só quando há para onde ir', async () => {
    const aoVerListaCompleta = vi.fn()
    const { rerender } = render(
      <CartaoRanking titulo="Clientes" subtitulo="Pelo valor pago" itens={itens} cabecalho="Cliente" medida="Valor pago" />,
    )
    expect(screen.queryByRole('button', { name: 'Ver lista completa' })).not.toBeInTheDocument()

    rerender(
      <CartaoRanking
        titulo="Clientes"
        subtitulo="Pelo valor pago"
        itens={itens}
        cabecalho="Cliente"
        medida="Valor pago"
        aoVerListaCompleta={aoVerListaCompleta}
      />,
    )
    await userEvent.click(screen.getByRole('button', { name: 'Ver lista completa' }))
    expect(aoVerListaCompleta).toHaveBeenCalledOnce()
  })
})
