import { fireEvent, screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { renderizarPagina, simularApi } from '../testes/renderizar'
import { Assistente } from './Assistente'
import { SUGESTOES } from './sugestoesAssistente'

function simularAssistente(responderPergunta: () => Response, configurado = true) {
  return simularApi((url) =>
    url.pathname === '/api/assistente'
      ? Response.json({ data: { configurado, modelo: 'gemini-teste' } })
      : responderPergunta(),
  )
}

/** Corpo JSON enviado na n-ésima chamada ao fetch */
function corpoEnviado(fetch: ReturnType<typeof simularApi>, indice: number) {
  const opcoes = (fetch.mock.calls[indice] as unknown[])[1] as RequestInit
  return JSON.parse(String(opcoes.body))
}

describe('Assistente', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
    sessionStorage.clear()
  })

  it('envia a pergunta com o histórico e mostra a resposta formatada', async () => {
    const fetch = simularAssistente(() =>
      Response.json({
        data: {
          resposta: 'Em dezembro:\n- **Valor pago:** R$ 250,00',
          ferramentas_usadas: [{ nome: 'consultar_indicadores', argumentos: {} }],
        },
      }),
    )
    renderizarPagina(<Assistente />, '/assistente')

    const caixa = await screen.findByLabelText('Sua pergunta')
    await waitFor(() => expect(caixa).toBeEnabled())
    fireEvent.change(caixa, { target: { value: 'Quanto vendemos?' } })
    fireEvent.keyDown(caixa, { key: 'Enter' })

    expect(await screen.findByText('Valor pago:')).toHaveProperty('tagName', 'STRONG')
    expect(screen.getByText('Quanto vendemos?')).toBeInTheDocument()
    expect(screen.getByText('Consultou: indicadores')).toBeInTheDocument()
    expect(corpoEnviado(fetch, 1)).toEqual({ pergunta: 'Quanto vendemos?', historico: [] })

    // A segunda pergunta leva a conversa anterior como contexto
    fireEvent.change(caixa, { target: { value: 'E em novembro?' } })
    fireEvent.click(screen.getByRole('button', { name: 'Enviar' }))
    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(3))
    expect(corpoEnviado(fetch, 2).historico).toEqual([
      { papel: 'usuario', texto: 'Quanto vendemos?' },
      { papel: 'assistente', texto: 'Em dezembro:\n- **Valor pago:** R$ 250,00' },
    ])
  })

  it('pergunta pela sugestão e limpa com "Nova conversa"', async () => {
    simularAssistente(() => Response.json({ data: { resposta: 'Resposta.', ferramentas_usadas: [] } }))
    renderizarPagina(<Assistente />, '/assistente')

    const sugestao = await screen.findByRole('button', { name: SUGESTOES[0] })
    await waitFor(() => expect(sugestao).toBeEnabled())
    fireEvent.click(sugestao)

    expect(await screen.findByText('Resposta.')).toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Nova conversa' }))
    expect(screen.queryByText('Resposta.')).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: SUGESTOES[0] })).toBeInTheDocument()
  })

  it('mostra o erro da API e devolve a pergunta para a caixa de texto', async () => {
    simularAssistente(() => Response.json({ message: 'Limite de uso do Gemini atingido.' }, { status: 503 }))
    renderizarPagina(<Assistente />, '/assistente')

    const caixa = await screen.findByLabelText('Sua pergunta')
    await waitFor(() => expect(caixa).toBeEnabled())
    fireEvent.change(caixa, { target: { value: 'Quanto vendemos?' } })
    fireEvent.click(screen.getByRole('button', { name: 'Enviar' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Limite de uso do Gemini atingido.')
    expect(caixa).toHaveValue('Quanto vendemos?')
  })

  it('avisa quando não está configurado e bloqueia o envio', async () => {
    simularAssistente(() => Response.json({}), false)
    renderizarPagina(<Assistente />, '/assistente')

    expect(await screen.findByRole('status')).toHaveTextContent('GEMINI_API_KEY')
    expect(screen.getByLabelText('Sua pergunta')).toBeDisabled()
    expect(screen.getByRole('button', { name: SUGESTOES[0] })).toBeDisabled()
  })
})
