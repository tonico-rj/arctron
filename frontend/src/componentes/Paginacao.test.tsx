import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { Paginacao } from './Paginacao'

describe('Paginacao', () => {
  it('bloqueia "Anterior" na primeira página e avança para a próxima', async () => {
    const aoMudar = vi.fn()
    render(<Paginacao pagina={1} totalPaginas={3} aoMudar={aoMudar} rotulo="Paginação de teste" />)

    expect(screen.getByRole('navigation', { name: 'Paginação de teste' })).toHaveTextContent('Página 1 de 3')
    expect(screen.getByRole('button', { name: 'Anterior' })).toBeDisabled()

    await userEvent.click(screen.getByRole('button', { name: 'Próxima' }))
    expect(aoMudar).toHaveBeenCalledWith(2)
  })

  it('bloqueia "Próxima" na última página', () => {
    render(<Paginacao pagina={3} totalPaginas={3} aoMudar={() => {}} rotulo="Paginação de teste" />)
    expect(screen.getByRole('button', { name: 'Próxima' })).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Anterior' })).toBeEnabled()
  })

  it('não aparece quando há uma página só', () => {
    render(<Paginacao pagina={1} totalPaginas={1} aoMudar={() => {}} rotulo="Paginação de teste" />)
    expect(screen.queryByRole('navigation')).not.toBeInTheDocument()
  })
})
