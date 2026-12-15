import { describe, expect, it } from 'vitest'
import { faixaDoValor, limitesDasFaixas, montarLinhas } from './estados'

describe('faixas do mapa', () => {
  it('divide os estados em 5 faixas com quantidades parecidas', () => {
    const valores = [10, 20, 30, 40, 50, 60, 70, 80, 90, 100]
    expect(limitesDasFaixas(valores)).toEqual([20, 40, 60, 80, 100])
  })

  it('ignora estados sem vendas e junta faixas repetidas', () => {
    expect(limitesDasFaixas([0, 5, 5, 5])).toEqual([5])
    expect(limitesDasFaixas([])).toEqual([])
  })

  it('classifica cada valor na sua faixa; sem vendas fica fora da escala', () => {
    const limites = [20, 40, 60, 80, 100]
    expect(faixaDoValor(15, limites)).toBe(0)
    expect(faixaDoValor(40, limites)).toBe(1)
    expect(faixaDoValor(100, limites)).toBe(4)
    expect(faixaDoValor(0, limites)).toBeNull()
  })
})

describe('montarLinhas', () => {
  it('ordena pelo valor, calcula o percentual e nomeia os estados', () => {
    const linhas = montarLinhas(
      [
        { uf: null, quantidade_compras: 1, soma_valor_final: '100.00' },
        { uf: 'RJ', quantidade_compras: 2, soma_valor_final: '300.00' },
      ],
      400,
    )
    expect(linhas.map((linha) => linha.nome)).toEqual(['Rio de Janeiro', 'Não informado'])
    expect(linhas[0].percentual).toBe(0.75)
  })
})
