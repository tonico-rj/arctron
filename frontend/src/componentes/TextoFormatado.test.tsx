import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { TextoFormatado } from './TextoFormatado'

describe('TextoFormatado', () => {
  it('monta parágrafos, listas e negrito', () => {
    const { container } = render(
      <TextoFormatado texto={'Resumo de **dezembro**.\n\nProdutos:\n* Boné: R$ 10,00\n- Tênis: R$ 20,00'} />,
    )

    expect(container.querySelectorAll('p')).toHaveLength(2)
    expect(screen.getByText('dezembro').tagName).toBe('STRONG')
    expect(screen.getAllByRole('listitem').map((li) => li.textContent)).toEqual(['Boné: R$ 10,00', 'Tênis: R$ 20,00'])
  })

  it('não interpreta HTML vindo da IA', () => {
    const { container } = render(<TextoFormatado texto={'<img src=x onerror="alert(1)">'} />)

    expect(container.querySelector('img')).toBeNull()
    expect(container.textContent).toBe('<img src=x onerror="alert(1)">')
  })
})
