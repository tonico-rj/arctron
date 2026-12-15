import { screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { renderizarPagina } from '../testes/renderizar'
import { BarraFiltros } from './BarraFiltros'

describe('BarraFiltros', () => {
  it('mostra todos os filtros nas abas de compras', () => {
    renderizarPagina(<BarraFiltros />)

    expect(screen.getByLabelText('Período')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Mais filtros' })).toBeInTheDocument()
  })

  it('na aba Clientes mostra só estado e busca de clientes', () => {
    renderizarPagina(<BarraFiltros apenasClientes />)

    expect(screen.queryByLabelText('Período')).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Mais filtros' })).not.toBeInTheDocument()
    expect(screen.getByLabelText('Estado')).toBeInTheDocument()
    expect(screen.getByPlaceholderText('Nome, e-mail ou CPF do cliente')).toBeInTheDocument()
  })
})
