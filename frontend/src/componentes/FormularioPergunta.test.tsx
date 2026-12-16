import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { FormularioPergunta } from './FormularioPergunta'

function Formulario({ aoEnviar, desabilitado = false }: { aoEnviar: (texto: string) => void; desabilitado?: boolean }) {
  const [texto, setTexto] = useState('')
  return (
    <FormularioPergunta texto={texto} aoMudar={setTexto} aoEnviar={aoEnviar} desabilitado={desabilitado} enviando={false} />
  )
}

describe('FormularioPergunta', () => {
  it('envia com Enter e quebra a linha com Shift+Enter', async () => {
    const aoEnviar = vi.fn()
    render(<Formulario aoEnviar={aoEnviar} />)
    const caixa = screen.getByRole('textbox', { name: 'Sua pergunta' })

    await userEvent.type(caixa, 'Qual o ticket{Shift>}{Enter}{/Shift}médio?')
    expect(aoEnviar).not.toHaveBeenCalled()
    expect(caixa).toHaveValue('Qual o ticket\nmédio?')

    await userEvent.type(caixa, '{Enter}')
    expect(aoEnviar).toHaveBeenCalledWith('Qual o ticket\nmédio?')
  })

  it('conta os caracteres e só libera o envio a partir de 3', async () => {
    render(<Formulario aoEnviar={() => {}} />)
    const enviar = screen.getByRole('button', { name: 'Enviar' })

    await userEvent.type(screen.getByRole('textbox'), 'oi')
    expect(screen.getByText('2/500')).toBeInTheDocument()
    expect(enviar).toBeDisabled()

    await userEvent.type(screen.getByRole('textbox'), '!')
    expect(enviar).toBeEnabled()
  })

  it('bloqueia tudo quando o assistente não está configurado', () => {
    render(<Formulario aoEnviar={() => {}} desabilitado />)
    expect(screen.getByRole('textbox')).toBeDisabled()
    expect(screen.getByRole('button', { name: 'Enviar' })).toBeDisabled()
  })
})
