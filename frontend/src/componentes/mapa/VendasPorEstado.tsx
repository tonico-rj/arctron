import { useState, type PointerEvent } from 'react'
import type { Indicadores } from '../../api/tipos'
import { formatarInteiro, formatarMoeda, formatarMoedaCompacta } from '../../formatacao'
import { ALTURA_MAPA, CONTORNOS_ESTADOS, LARGURA_MAPA } from './contornosEstados'
import { NOMES_ESTADOS, QUANTIDADE_FAIXAS, faixaDoValor, limitesDasFaixas, montarLinhas, type LinhaEstado } from './estados'
import './VendasPorEstado.css'

interface Props {
  porUf: Indicadores['por_uf']
  totalValorPago: string
}

/**
 * Mapa do Brasil com os estados coloridos pelo valor pago (escala de um tom
 * só, do claro ao escuro) e a tabela com os totais por UF ao lado.
 * Selecionar um estado no mapa destaca a linha na tabela e vice-versa.
 */
export function VendasPorEstado({ porUf, totalValorPago }: Props) {
  const [selecionado, setSelecionado] = useState<string | null>(null)
  const [sobMouse, setSobMouse] = useState<string | null>(null)
  const [posicaoDica, setPosicaoDica] = useState<{ x: number; y: number } | null>(null)

  const linhas = montarLinhas(porUf, Number(totalValorPago))
  const porSigla = new Map(linhas.filter((linha) => linha.uf).map((linha) => [linha.uf as string, linha]))
  const limites = limitesDasFaixas(linhas.filter((linha) => linha.uf).map((linha) => linha.valor))
  const destacado = sobMouse ?? selecionado
  const linhaDica = sobMouse ? (porSigla.get(sobMouse) ?? linhaVazia(sobMouse)) : null

  function alternar(uf: string) {
    setSelecionado((atual) => (atual === uf ? null : uf))
  }

  function moverDica(evento: PointerEvent<SVGElement>) {
    const caixa = evento.currentTarget.closest('.vendas-estado__mapa')?.getBoundingClientRect()
    if (caixa) setPosicaoDica({ x: evento.clientX - caixa.left, y: evento.clientY - caixa.top })
  }

  return (
    <div className="vendas-estado">
      <div className="vendas-estado__mapa">
        <svg
          viewBox={`0 0 ${LARGURA_MAPA} ${ALTURA_MAPA}`}
          role="group"
          aria-label="Mapa do Brasil com o valor pago por estado"
          onPointerLeave={() => setSobMouse(null)}
        >
          {Object.entries(CONTORNOS_ESTADOS).map(([uf, caminho]) => {
            const linha = porSigla.get(uf)
            const faixa = faixaDoValor(linha?.valor ?? 0, limites)
            const classes = [
              'vendas-estado__uf',
              faixa === null ? 'vendas-estado__uf--sem-vendas' : `faixa-${degrauDaFaixa(faixa, limites.length)}`,
              destacado === uf && 'vendas-estado__uf--destacado',
            ]
            return (
              <path
                key={uf}
                d={caminho}
                className={classes.filter(Boolean).join(' ')}
                tabIndex={0}
                role="button"
                aria-pressed={selecionado === uf}
                aria-label={descrever(linha ?? linhaVazia(uf))}
                onPointerEnter={(evento) => {
                  setSobMouse(uf)
                  moverDica(evento)
                }}
                onPointerMove={moverDica}
                onClick={() => alternar(uf)}
                onKeyDown={(evento) => {
                  if (evento.key === 'Enter' || evento.key === ' ') {
                    evento.preventDefault()
                    alternar(uf)
                  }
                }}
              />
            )
          })}
          {/* O estado destacado é redesenhado por cima, para o contorno não ficar escondido pelos vizinhos */}
          {destacado && CONTORNOS_ESTADOS[destacado] && (
            <path d={CONTORNOS_ESTADOS[destacado]} className="vendas-estado__contorno" aria-hidden="true" />
          )}
        </svg>

        {linhaDica && posicaoDica && (
          <div className="vendas-estado__dica dica-grafico" role="tooltip" style={{ left: posicaoDica.x, top: posicaoDica.y }}>
            <strong>{formatarMoeda(linhaDica.valor)}</strong>
            <span className="texto-secundario">{linhaDica.nome}</span>
            <span>{plural(linhaDica.quantidade)}</span>
            {linhaDica.valor > 0 && <span>{formatarPercentual(linhaDica.percentual)} do total</span>}
          </div>
        )}

        <Legenda limites={limites} />
      </div>

      <div className="vendas-estado__tabela">
        <table className="tabela-simples">
          <thead>
            <tr>
              <th className="numero">Pos.</th>
              <th>Estado</th>
              <th className="numero">Compras</th>
              <th className="numero">Valor pago</th>
              <th className="numero">%</th>
            </tr>
          </thead>
          <tbody>
            {linhas.map((linha, indice) => (
              <tr
                key={linha.uf ?? 'nao-informado'}
                className={linha.uf && destacado === linha.uf ? 'linha-destacada' : undefined}
                aria-selected={linha.uf ? selecionado === linha.uf : undefined}
                onPointerEnter={() => linha.uf && setSobMouse(linha.uf)}
                onPointerLeave={() => setSobMouse(null)}
                onClick={() => linha.uf && alternar(linha.uf)}
              >
                <td className="numero texto-secundario">{indice + 1}º</td>
                <td>
                  {linha.uf && <span className="vendas-estado__sigla">{linha.uf}</span>}
                  {linha.nome}
                </td>
                <td className="numero">{formatarInteiro(linha.quantidade)}</td>
                <td className="numero">{formatarMoeda(linha.valor)}</td>
                <td className="numero texto-secundario">{formatarPercentual(linha.percentual)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}

function Legenda({ limites }: { limites: number[] }) {
  return (
    <div className="vendas-estado__legenda" aria-label="Legenda: faixas de valor pago">
      <span className="texto-secundario">Valor pago</span>
      <ul>
        {limites.map((limite, indice) => (
          <li key={limite}>
            <span className={`vendas-estado__amostra faixa-${degrauDaFaixa(indice, limites.length)}`} />
            até {formatarMoedaCompacta(limite)}
          </li>
        ))}
        <li>
          <span className="vendas-estado__amostra vendas-estado__uf--sem-vendas" />
          sem vendas
        </li>
      </ul>
    </div>
  )
}

function linhaVazia(uf: string): LinhaEstado {
  return { uf, nome: NOMES_ESTADOS[uf] ?? uf, quantidade: 0, valor: 0, percentual: 0 }
}

/** Com menos faixas que cores, espalha as faixas pela escala inteira */
function degrauDaFaixa(faixa: number, totalFaixas: number): number {
  if (totalFaixas <= 1) return QUANTIDADE_FAIXAS - 1
  return Math.round((faixa * (QUANTIDADE_FAIXAS - 1)) / (totalFaixas - 1))
}

function descrever(linha: LinhaEstado): string {
  if (linha.valor === 0) return `${linha.nome}: sem vendas`
  return `${linha.nome}: ${formatarMoeda(linha.valor)}, ${plural(linha.quantidade)}`
}

function plural(quantidade: number): string {
  return `${formatarInteiro(quantidade)} ${quantidade === 1 ? 'compra' : 'compras'}`
}

const percentual = new Intl.NumberFormat('pt-BR', { style: 'percent', maximumFractionDigits: 1 })

function formatarPercentual(valor: number): string {
  return percentual.format(valor)
}
