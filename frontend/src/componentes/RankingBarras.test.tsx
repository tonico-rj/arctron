import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { RankingBarras, type ItemRanking } from './RankingBarras'

const itens: ItemRanking[] = [
  { chave: 'a', rotulo: 'Maior', valor: 200, valorFormatado: 'R$ 200,00', detalhes: [['Compras', '4']] },
  { chave: 'b', rotulo: 'Menor', valor: 50, valorFormatado: 'R$ 50,00' },
]

describe('RankingBarras', () => {
  it('desenha barras proporcionais ao maior valor', () => {
    render(<RankingBarras itens={itens} medida="valor pago" />)
    const barras = screen.getAllByTestId('barra')
    expect(barras[0]).toHaveStyle({ width: '100%' })
    expect(barras[1]).toHaveStyle({ width: '25%' })
  })

  it('mostra os detalhes ao focar a linha pelo teclado', async () => {
    render(<RankingBarras itens={itens} medida="valor pago" />)
    expect(screen.queryByRole('tooltip')).not.toBeInTheDocument()

    await userEvent.tab()

    expect(screen.getByRole('tooltip')).toHaveTextContent('Compras: 4')
  })
})
