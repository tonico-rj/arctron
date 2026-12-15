import { useCallback, useEffect, useMemo, useState } from 'react'
import { useSearchParams } from 'react-router'
import { FILTROS_VAZIOS, filtrosParaUrl, lerFiltros, type Filtros } from './filtros'

/** Parâmetros da URL que não são filtros, mas devem sobreviver a uma troca de filtro */
const PARAMETROS_PRESERVADOS = ['ordenar_por', 'direcao']

/**
 * Filtros atuais (lidos da URL) e funções para alterá-los.
 * Alterar um filtro volta a listagem para a 1ª página.
 */
export function useFiltros() {
  const [parametros, setParametros] = useSearchParams()
  const filtros = useMemo(() => lerFiltros(parametros), [parametros])

  const alterar = useCallback(
    (mudancas: Partial<Filtros>) => {
      setParametros(
        (atuais) => {
          const novos = filtrosParaUrl({ ...lerFiltros(atuais), ...mudancas })
          for (const chave of PARAMETROS_PRESERVADOS) {
            const valor = atuais.get(chave)
            if (valor) novos.set(chave, valor)
          }
          return novos
        },
        { replace: true },
      )
    },
    [setParametros],
  )

  const limpar = useCallback(() => alterar(FILTROS_VAZIOS), [alterar])

  return { filtros, alterar, limpar }
}

/** Devolve o valor somente depois de ele ficar `atraso` ms sem mudar (digitação) */
export function useValorAtrasado<T>(valor: T, atraso = 400): T {
  const [atrasado, setAtrasado] = useState(valor)

  useEffect(() => {
    const temporizador = setTimeout(() => setAtrasado(valor), atraso)
    return () => clearTimeout(temporizador)
  }, [valor, atraso])

  return atrasado
}
