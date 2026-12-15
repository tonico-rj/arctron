// Cliente HTTP mínimo para a API.

// Em desenvolvimento a URL é relativa (proxy do Vite repassa /api ao Laravel).
// Em produção, VITE_URL_API aponta para o domínio da API.
export const URL_API: string = import.meta.env.VITE_URL_API ?? '/api'

export class ErroApi extends Error {
  readonly status: number

  constructor(status: number, mensagem: string) {
    super(mensagem)
    this.status = status
  }
}

export async function buscarJson<T>(caminho: string, parametros?: URLSearchParams): Promise<T> {
  const consulta = parametros && parametros.size > 0 ? `?${parametros}` : ''
  const resposta = await fetch(`${URL_API}${caminho}${consulta}`, {
    headers: { Accept: 'application/json' },
  })

  if (!resposta.ok) {
    // A API devolve { message } em português nos erros
    const corpo = await resposta.json().catch(() => null)
    throw new ErroApi(resposta.status, corpo?.message ?? `A API respondeu com o status ${resposta.status}`)
  }

  return resposta.json()
}
