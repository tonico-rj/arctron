import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { clientesInativosExemplo } from '../testes/dados'
import { renderizarPagina, semEspacoEspecial, simularApi, urlChamada } from '../testes/renderizar'
import { ClientesInativos } from './ClientesInativos'

describe('ClientesInativos', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('mostra as quatro faixas com quantidade e percentual de clientes', async () => {
    simularApi(() => Response.json(clientesInativosExemplo))
    renderizarPagina(<ClientesInativos uf="" busca="" />)

    const grupo = await screen.findByRole('group', { name: 'Filtrar clientes pela faixa de dias' })
    const botoes = within(grupo).getAllByRole('button')

    expect(botoes.map((botao) => botao.querySelector('.inativos__rotulo')?.textContent)).toEqual([
      'Todos',
      'Até 30 dias',
      '31 a 60 dias',
      '61 a 90 dias',
      'Mais de 90 dias',
    ])
    expect(botoes[0]).toHaveTextContent('4 clientes')
    expect(semEspacoEspecial(botoes[4].textContent)).toContain('1 cliente25,0% · R$ 500,00 já pagos')
    expect(screen.getByText(/até 15\/12\/2026/)).toBeInTheDocument()
  })

  it('lista os clientes com a última compra e os dias sem comprar', async () => {
    simularApi(() => Response.json(clientesInativosExemplo))
    renderizarPagina(<ClientesInativos uf="" busca="" />)

    const linhas = within(await screen.findByRole('table')).getAllByRole('row')
    expect(linhas[1]).toHaveTextContent('João Lima')
    expect(linhas[1]).toHaveTextContent('20/08/2026')
    expect(linhas[1]).toHaveTextContent('117')
    // Sem cidade, mostra o e-mail para identificar o cliente
    expect(linhas[1]).toHaveTextContent('joao@exemplo.com')
    expect(linhas[2]).toHaveTextContent('Niterói/RJ')
  })

  it('filtra pela faixa escolhida e repassa o estado do painel', async () => {
    const fetch = simularApi(() => Response.json(clientesInativosExemplo))
    renderizarPagina(<ClientesInativos uf="RJ" busca="" />)

    await screen.findByRole('table')
    expect(urlChamada(fetch, 0).pathname).toBe('/api/indicadores/clientes-inativos')
    expect(urlChamada(fetch, 0).searchParams.get('uf')).toBe('RJ')
    expect(urlChamada(fetch, 0).searchParams.has('faixa')).toBe(false)

    const botao = screen.getByRole('button', { name: /Mais de 90 dias/ })
    await userEvent.click(botao)

    expect(botao).toHaveAttribute('aria-pressed', 'true')
    expect(urlChamada(fetch, 1).searchParams.get('faixa')).toBe('mais_de_90')
    expect(urlChamada(fetch, 1).searchParams.get('page')).toBe('1')
  })

  it('avisa quando não há clientes', async () => {
    const vazio = {
      ...clientesInativosExemplo,
      data: {
        ...clientesInativosExemplo.data,
        faixas: clientesInativosExemplo.data.faixas.map((faixa) => ({ ...faixa, quantidade_clientes: 0 })),
        clientes: [],
      },
    }
    simularApi(() => Response.json(vazio))
    renderizarPagina(<ClientesInativos uf="" busca="" />)

    expect(await screen.findByText('Nenhum cliente com compras no filtro selecionado.')).toBeInTheDocument()
  })
})
