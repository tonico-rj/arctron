import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { respostaDoPainel } from '../testes/dados'
import { renderizarPagina, semEspacoEspecial, simularApi, urlChamada } from '../testes/renderizar'
import { Painel } from './Painel'

describe('Painel', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('mostra os indicadores com o desconto negativo e em destaque', async () => {
    simularApi(respostaDoPainel)
    renderizarPagina(<Painel />)

    const destaque = await screen.findByRole('region', { name: 'Valor pago' })
    expect(semEspacoEspecial(destaque.textContent)).toContain('R$ 1.400,00')

    const descontos = screen.getByRole('region', { name: 'Descontos' })
    const valor = within(descontos).getByText(
      (_, elemento) => elemento?.className === 'desconto' && elemento.parentElement?.className === 'indicador__valor',
    )
    expect(semEspacoEspecial(valor.textContent)).toBe('-R$ 100,00')
    expect(descontos).toHaveTextContent('6,7% do valor bruto')
  })

  it('mostra o valor por mês com a legenda de valor pago e desconto', async () => {
    simularApi(respostaDoPainel)
    renderizarPagina(<Painel />)

    const legenda = await screen.findByRole('list', { name: 'Legenda' })
    expect(legenda).toHaveTextContent('Valor pago')
    expect(legenda).toHaveTextContent('Desconto')
  })

  it('repassa os filtros da URL para a API', async () => {
    const fetch = simularApi(respostaDoPainel)
    renderizarPagina(<Painel />, '/?uf=RJ&busca=maria')

    await screen.findByRole('region', { name: 'Valor pago' })
    const url = urlChamada(fetch, 0)
    expect(url.pathname).toBe('/api/indicadores')
    expect(url.searchParams.get('uf')).toBe('RJ')
    expect(url.searchParams.get('busca')).toBe('maria')
  })

  it('exibe a mensagem de erro da API', async () => {
    simularApi(() => Response.json({ message: 'O campo uf é inválido.' }, { status: 422 }))
    renderizarPagina(<Painel />, '/?uf=XX')

    expect(await screen.findByRole('alert')).toHaveTextContent('O campo uf é inválido.')
  })

  it('abre a lista completa de clientes com os filtros e a paginação', async () => {
    const fetch = simularApi(respostaDoPainel)
    renderizarPagina(<Painel />, '/?uf=RJ')

    const titulo = await screen.findByRole('heading', { name: 'Clientes que mais compraram' })
    const ranking = titulo.closest('section') as HTMLElement
    await userEvent.click(within(ranking).getByRole('button', { name: 'Ver lista completa' }))

    const lista = await screen.findByRole('dialog', { name: 'Todos os clientes' })
    expect(await within(lista).findByText('Cliente 1')).toBeInTheDocument()
    expect(lista).toHaveTextContent('12 no filtro selecionado')

    const chamada = fetch.mock.calls.map((_, indice) => urlChamada(fetch, indice)).find((url) => url.pathname === '/api/indicadores/clientes')
    expect(chamada?.searchParams.get('uf')).toBe('RJ')
    expect(chamada?.searchParams.get('page')).toBe('1')

    await userEvent.click(within(lista).getByRole('button', { name: 'Próxima' }))
    expect(await within(lista).findByText('Cliente 11')).toBeInTheDocument()
    // A posição continua a contagem da página anterior
    expect(within(lista).getAllByRole('row')[1]).toHaveTextContent(/^11/)
    expect(within(lista).getByText('Página 2 de 2')).toBeInTheDocument()
  })

  it('abre a lista de produtos depois de fechar a de clientes', async () => {
    simularApi(respostaDoPainel)
    renderizarPagina(<Painel />)

    const tituloClientes = await screen.findByRole('heading', { name: 'Clientes que mais compraram' })
    await userEvent.click(within(tituloClientes.closest('section') as HTMLElement).getByRole('button', { name: 'Ver lista completa' }))
    const listaClientes = await screen.findByRole('dialog', { name: 'Todos os clientes' })
    await within(listaClientes).findByText('Cliente 1')
    await userEvent.click(within(listaClientes).getByRole('button', { name: 'Fechar' }))

    const titulo = await screen.findByRole('heading', { name: 'Produtos mais vendidos' })
    const ranking = titulo.closest('section') as HTMLElement
    await userEvent.click(within(ranking).getByRole('button', { name: 'Ver lista completa' }))

    const lista = await screen.findByRole('dialog', { name: 'Todos os produtos' })
    expect(await within(lista).findByText('Camiseta')).toBeInTheDocument()
    // Uma página só: sem botões de paginação
    expect(within(lista).queryByRole('navigation')).not.toBeInTheDocument()
  })
})
