// Assistente de IA: situação (configurado?) e envio de perguntas.

import { useMutation, useQuery } from '@tanstack/react-query'
import { buscarJson, enviarJson } from './cliente'
import type { MensagemAssistente, RespostaAssistente, SituacaoAssistente } from './tipos'

export function useSituacaoAssistente() {
  return useQuery({
    queryKey: ['assistente'],
    queryFn: () => buscarJson<{ data: SituacaoAssistente }>('/assistente').then((r) => r.data),
    staleTime: Infinity,
  })
}

export interface Pergunta {
  pergunta: string
  historico: MensagemAssistente[]
}

export function usePerguntarAssistente() {
  return useMutation({
    mutationFn: (dados: Pergunta) =>
      enviarJson<{ data: RespostaAssistente }>('/assistente/perguntas', dados).then((r) => r.data),
  })
}
