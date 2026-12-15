// Filtros do painel. Ficam na URL (?data_inicio=...&uf=...) para que a página
// possa ser recarregada ou compartilhada mantendo o mesmo recorte, e são
// aplicados igualmente aos indicadores e à listagem (os números sempre batem).

export interface Filtros {
  periodo: PeriodoId
  data_inicio: string
  data_fim: string
  uf: string
  busca: string
  codigo_referencia: string
  cliente_nome: string
  cliente_email: string
  cliente_cpf: string
  valor_minimo: string
  valor_maximo: string
}

export type PeriodoId = 'tudo' | '30d' | '90d' | 'mes' | 'ano' | 'personalizado'

export const PERIODOS: { id: PeriodoId; rotulo: string }[] = [
  { id: 'tudo', rotulo: 'Todo o período' },
  { id: '30d', rotulo: 'Últimos 30 dias' },
  { id: '90d', rotulo: 'Últimos 90 dias' },
  { id: 'mes', rotulo: 'Este mês' },
  { id: 'ano', rotulo: 'Este ano' },
  { id: 'personalizado', rotulo: 'Personalizado' },
]

export const FILTROS_VAZIOS: Filtros = {
  periodo: 'tudo',
  data_inicio: '',
  data_fim: '',
  uf: '',
  busca: '',
  codigo_referencia: '',
  cliente_nome: '',
  cliente_email: '',
  cliente_cpf: '',
  valor_minimo: '',
  valor_maximo: '',
}

/** Campos de texto livre: mudam a cada tecla e por isso são aplicados com atraso */
export const CAMPOS_DE_TEXTO = [
  'busca',
  'codigo_referencia',
  'cliente_nome',
  'cliente_email',
  'cliente_cpf',
  'valor_minimo',
  'valor_maximo',
] as const

/** Campos além de período, UF e busca (ficam no painel "Mais filtros") */
export const CAMPOS_AVANCADOS = [
  'codigo_referencia',
  'cliente_nome',
  'cliente_email',
  'cliente_cpf',
  'valor_minimo',
  'valor_maximo',
] as const

export function lerFiltros(parametros: URLSearchParams): Filtros {
  const filtros = { ...FILTROS_VAZIOS }
  for (const chave of Object.keys(FILTROS_VAZIOS) as (keyof Filtros)[]) {
    const valor = parametros.get(chave)
    if (valor !== null) (filtros as Record<string, string>)[chave] = valor
  }
  if (!PERIODOS.some((p) => p.id === filtros.periodo)) filtros.periodo = 'tudo'
  return filtros
}

/** Para a URL da página: só o que difere do padrão */
export function filtrosParaUrl(filtros: Filtros): URLSearchParams {
  const parametros = new URLSearchParams()
  for (const [chave, valor] of Object.entries(filtros)) {
    if (valor !== '' && valor !== FILTROS_VAZIOS[chave as keyof Filtros]) parametros.set(chave, valor)
  }
  return parametros
}

/**
 * Para a API: converte o período escolhido em data_inicio/data_fim e
 * descarta o que a API não conhece (o id do período).
 */
export function filtrosParaApi(filtros: Filtros, hoje: Date = new Date()): URLSearchParams {
  const { periodo, data_inicio, data_fim, ...demais } = filtros
  const intervalo = periodo === 'personalizado' ? { data_inicio, data_fim } : intervaloDoPeriodo(periodo, hoje)

  const parametros = new URLSearchParams()
  for (const [chave, valor] of Object.entries({ ...demais, ...intervalo })) {
    const texto = valor.trim()
    if (texto !== '') parametros.set(chave, texto)
  }
  return parametros
}

export function intervaloDoPeriodo(periodo: PeriodoId, hoje: Date): { data_inicio: string; data_fim: string } {
  const fim = paraIso(hoje)
  switch (periodo) {
    case '30d':
      return { data_inicio: paraIso(somarDias(hoje, -29)), data_fim: fim }
    case '90d':
      return { data_inicio: paraIso(somarDias(hoje, -89)), data_fim: fim }
    case 'mes':
      return { data_inicio: paraIso(new Date(hoje.getFullYear(), hoje.getMonth(), 1)), data_fim: fim }
    case 'ano':
      return { data_inicio: paraIso(new Date(hoje.getFullYear(), 0, 1)), data_fim: fim }
    default:
      return { data_inicio: '', data_fim: '' }
  }
}

export function contarFiltrosAvancados(filtros: Filtros): number {
  return CAMPOS_AVANCADOS.filter((campo) => filtros[campo].trim() !== '').length
}

function somarDias(data: Date, dias: number): Date {
  const resultado = new Date(data)
  resultado.setDate(resultado.getDate() + dias)
  return resultado
}

/** Data local (não UTC) no formato AAAA-MM-DD */
function paraIso(data: Date): string {
  const mes = String(data.getMonth() + 1).padStart(2, '0')
  const dia = String(data.getDate()).padStart(2, '0')
  return `${data.getFullYear()}-${mes}-${dia}`
}
