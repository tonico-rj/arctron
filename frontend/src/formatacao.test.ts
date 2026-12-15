import { describe, expect, it } from 'vitest'
import {
  formatarCpf,
  formatarDataHora,
  formatarDesconto,
  formatarMesCurto,
  formatarMesExtenso,
  formatarMoeda,
} from './formatacao'

// O Intl separa "R$" do número com espaço não separável
const semEspacoEspecial = (texto: string) => texto.replace(/ /g, ' ')

describe('formatacao', () => {
  it('formata moeda em reais a partir da string da API', () => {
    expect(semEspacoEspecial(formatarMoeda('1234.5'))).toBe('R$ 1.234,50')
  })

  it('exibe o desconto como negativo, embora chegue positivo', () => {
    expect(semEspacoEspecial(formatarDesconto('20.00'))).toBe('-R$ 20,00')
  })

  it('não coloca sinal em desconto zero', () => {
    expect(semEspacoEspecial(formatarDesconto('0.00'))).toBe('R$ 0,00')
  })

  it('formata CPF somente com dígitos', () => {
    expect(formatarCpf('52998224725')).toBe('529.982.247-25')
  })

  it('mantém o horário informado pela API, sem converter fuso', () => {
    expect(formatarDataHora('2026-12-15T10:30:00-03:00')).toBe('15/12/2026 10:30')
  })

  it('formata meses', () => {
    expect(formatarMesCurto('2026-07')).toBe('jul/26')
    expect(formatarMesExtenso('2026-07')).toBe('julho de 2026')
  })
})
