// Comunicação com o endpoint de saúde da API (GET /api/saude)

import { useQuery } from '@tanstack/react-query'
import { URL_API } from './cliente'

export interface StatusServico {
  ok: boolean
  mensagem: string
}

export interface RespostaSaude {
  status: 'ok' | 'falha'
  servicos: Record<string, StatusServico>
}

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

/** Consulta a saúde da API a cada 30 segundos */
export function useSaude() {
  return useQuery({ queryKey: ['saude'], queryFn: buscarSaude, refetchInterval: 30_000, retry: false })
}
