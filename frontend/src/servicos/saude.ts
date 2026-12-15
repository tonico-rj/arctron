// Comunicação com o endpoint de saúde da API (GET /api/saude)

export interface StatusServico {
  ok: boolean
  mensagem: string
}

export interface RespostaSaude {
  status: 'ok' | 'falha'
  servicos: Record<string, StatusServico>
}

// Em desenvolvimento a URL é relativa (proxy do Vite).
// Em produção, VITE_URL_API aponta para o domínio da API.
const URL_API = import.meta.env.VITE_URL_API ?? '/api'

export async function buscarSaude(): Promise<RespostaSaude> {
  const resposta = await fetch(`${URL_API}/saude`, {
    headers: { Accept: 'application/json' },
  })

  // 503 também traz o corpo com o detalhe de cada serviço
  if (!resposta.ok && resposta.status !== 503) {
    throw new Error(`A API respondeu com o status ${resposta.status}`)
  }

  return resposta.json()
}
