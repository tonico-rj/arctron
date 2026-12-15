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

  return lerResposta<T>(resposta)
}

export async function enviarJson<T>(caminho: string, corpo: unknown): Promise<T> {
  const resposta = await fetch(`${URL_API}${caminho}`, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify(corpo),
  })

  return lerResposta<T>(resposta)
}

async function lerResposta<T>(resposta: Response): Promise<T> {
  if (!resposta.ok) {
    // A API devolve { message } em português nos erros
    const corpo = await resposta.json().catch(() => null)
    throw new ErroApi(resposta.status, corpo?.message ?? `A API respondeu com o status ${resposta.status}`)
  }

  return resposta.json()
}
