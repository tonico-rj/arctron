// Formatação para exibição em pt-BR.
// Os valores chegam da API sempre positivos; o sinal negativo do desconto é
// aplicado somente aqui, na exibição.

const moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const moedaCompacta = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
  notation: 'compact',
  maximumFractionDigits: 1,
})
const inteiro = new Intl.NumberFormat('pt-BR')

/** "1234.5" -> "R$ 1.234,50" */
export function formatarMoeda(valor: string | number): string {
  return moeda.format(Number(valor))
}

/** Eixos de gráfico: "15000" -> "R$ 15 mil" */
export function formatarMoedaCompacta(valor: number): string {
  return moedaCompacta.format(valor)
}

/** Desconto sempre exibido como negativo: "20.00" -> "-R$ 20,00"; zero fica "R$ 0,00" */
export function formatarDesconto(valor: string | number): string {
  const numero = Number(valor)
  return numero > 0 ? `-${moeda.format(numero)}` : moeda.format(0)
}

export function temDesconto(valor: string | number): boolean {
  return Number(valor) > 0
}

export function formatarInteiro(valor: number): string {
  return inteiro.format(valor)
}

const percentual = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

/** "4.02" (já em %) -> "4,0%" */
export function formatarPercentual(valor: string | number): string {
  return `${percentual.format(Number(valor))}%`
}

/** "2026-12-15T10:30:00-03:00" -> "15/12/2026" */
export function formatarData(iso: string): string {
  const [ano, mes, dia] = iso.slice(0, 10).split('-')
  return `${dia}/${mes}/${ano}`
}

/** "52998224725" -> "529.982.247-25" */
export function formatarCpf(cpf: string): string {
  const digitos = cpf.replace(/\D/g, '')
  if (digitos.length !== 11) return cpf
  return digitos.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4')
}

/**
 * "2026-12-15T10:30:00-03:00" -> "15/12/2026 10:30".
 * Mostra o horário como a API informou (Brasília), independente do fuso do navegador.
 */
export function formatarDataHora(iso: string): string {
  const [data, hora = ''] = iso.split('T')
  const [ano, mes, dia] = data.split('-')
  return `${dia}/${mes}/${ano} ${hora.slice(0, 5)}`.trim()
}

const MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez']

/** "2026-07" -> "jul/26" */
export function formatarMesCurto(anoMes: string): string {
  const [ano, mes] = anoMes.split('-')
  return `${MESES[Number(mes) - 1]}/${ano.slice(2)}`
}

/** "2026-07" -> "julho de 2026" */
export function formatarMesExtenso(anoMes: string): string {
  const [ano, mes] = anoMes.split('-')
  const nome = new Date(Number(ano), Number(mes) - 1, 1).toLocaleDateString('pt-BR', { month: 'long' })
  return `${nome} de ${ano}`
}
