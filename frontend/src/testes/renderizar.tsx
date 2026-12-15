import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactElement } from 'react'
import { MemoryRouter } from 'react-router'
import { vi } from 'vitest'

/** Renderiza uma página com React Query e rotas, começando na URL informada */
export function renderizarPagina(pagina: ReactElement, url = '/') {
  const cliente = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={cliente}>
      <MemoryRouter initialEntries={[url]}>{pagina}</MemoryRouter>
    </QueryClientProvider>,
  )
}

/** Substitui o fetch global; devolve o mock para inspecionar as URLs chamadas */
export function simularApi(responder: (url: URL) => Response) {
  const fetch = vi.fn(async (endereco: RequestInfo | URL) => responder(new URL(String(endereco), 'http://localhost')))
  vi.stubGlobal('fetch', fetch)
  return fetch
}

/** URL da n-ésima chamada ao fetch simulado */
export function urlChamada(fetch: ReturnType<typeof simularApi>, indice: number): URL {
  return new URL(String((fetch.mock.calls[indice] as unknown[])[0]), 'http://localhost')
}

/** O Intl separa "R$" do número com espaço não separável */
export const semEspacoEspecial = (texto: string | null | undefined) => texto?.replace(/ /g, ' ')
