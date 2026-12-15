import { describe, expect, it } from 'vitest'
import { indicadoresExemplo } from '../testes/dados'
import { rankingClientes, rankingEstados, rankingProdutos } from './rankings'

describe('rankings', () => {
  it('monta o ranking de clientes com cidade e UF como complemento', () => {
    const [maria, joao] = rankingClientes(indicadoresExemplo)
    expect(maria).toMatchObject({ chave: '1', rotulo: 'Maria Souza', complemento: 'Niterói - RJ', valor: 900 })
    expect(joao.complemento).toBeUndefined()
  })

  it('usa o valor bruto no ranking de produtos e flexiona o plural', () => {
    const [camiseta, bone] = rankingProdutos(indicadoresExemplo)
    expect(camiseta.valor).toBe(1000)
    expect(camiseta.complemento).toBe('4 unidades em 2 compras')
    expect(bone.complemento).toBe('1 unidade em 1 compra')
  })

  it('rotula clientes sem UF como "Não informado"', () => {
    expect(rankingEstados(indicadoresExemplo).map((item) => item.rotulo)).toEqual(['RJ', 'Não informado'])
  })
})
