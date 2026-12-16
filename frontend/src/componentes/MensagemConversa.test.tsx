import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { MensagemConversa } from './MensagemConversa'

describe('MensagemConversa', () => {
  it('lista as consultas usadas pela IA, sem repetir', () => {
    render(
      <MensagemConversa
        mensagem={{
          papel: 'assistente',
          texto: 'O ticket médio foi **R$ 466,67**.',
          ferramentas: [
            { nome: 'consultar_indicadores', argumentos: {} },
            { nome: 'consultar_indicadores', argumentos: { uf: 'RJ' } },
            { nome: 'buscar_compras', argumentos: {} },
          ],
        }}
      />,
    )

    expect(screen.getByRole('heading', { name: 'Assistente' })).toBeInTheDocument()
    expect(screen.getByText('R$ 466,67').tagName).toBe('STRONG')
    expect(screen.getByText('Consultou: indicadores, busca de compras')).toBeInTheDocument()
  })

  it('mostra a pergunta da pessoa como texto puro', () => {
    render(<MensagemConversa mensagem={{ papel: 'usuario', texto: '**não** é negrito' }} />)

    expect(screen.getByRole('heading', { name: 'Você' })).toBeInTheDocument()
    expect(screen.getByRole('article')).toHaveTextContent('**não** é negrito')
    expect(screen.queryByText(/Consultou/)).not.toBeInTheDocument()
  })
})
