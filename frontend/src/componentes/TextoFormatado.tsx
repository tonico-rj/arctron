import { Fragment, type ReactNode } from 'react'

/**
 * Exibe o texto do assistente com a formatação mínima que ele usa: parágrafos,
 * listas ("- " ou "* ") e **negrito**. Gera elementos React (nunca HTML cru),
 * então nada no texto vindo da IA é interpretado como código.
 */
export function TextoFormatado({ texto }: { texto: string }) {
  const blocos = texto.trim().split(/\n\s*\n/)

  return (
    <>
      {blocos.map((bloco, i) => {
        const linhas = bloco.split('\n').filter((linha) => linha.trim() !== '')
        const itens = linhas.filter((linha) => /^\s*[-*]\s+/.test(linha))

        if (itens.length === 0) {
          return <p key={i}>{comQuebras(linhas)}</p>
        }

        // Um bloco pode ter uma frase de abertura seguida da lista
        const abertura = linhas.filter((linha) => !/^\s*[-*]\s+/.test(linha))
        return (
          <Fragment key={i}>
            {abertura.length > 0 && <p>{comQuebras(abertura)}</p>}
            <ul>
              {itens.map((item, j) => (
                <li key={j}>{comNegrito(item.replace(/^\s*[-*]\s+/, ''))}</li>
              ))}
            </ul>
          </Fragment>
        )
      })}
    </>
  )
}

function comQuebras(linhas: string[]): ReactNode[] {
  return linhas.flatMap((linha, i) => (i === 0 ? [comNegrito(linha)] : [<br key={`br${i}`} />, comNegrito(linha)]))
}

function comNegrito(texto: string): ReactNode {
  const partes = texto.split(/\*\*(.+?)\*\*/g)
  // split com grupo de captura: índices ímpares são o texto entre os **
  return partes.map((parte, i) => (i % 2 === 1 ? <strong key={i}>{parte}</strong> : <Fragment key={i}>{parte}</Fragment>))
}
