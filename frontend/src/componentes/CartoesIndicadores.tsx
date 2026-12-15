import type { ReactNode } from 'react'
import type { Indicadores } from '../api/tipos'
import { formatarDesconto, formatarInteiro, formatarMoeda, formatarPercentual, temDesconto } from '../formatacao'
import './CartoesIndicadores.css'

/**
 * Linha de indicadores: um número em destaque (valor pago) e cartões menores.
 * Números isolados comunicam melhor que gráficos de uma barra só.
 */
export function CartoesIndicadores({ indicadores }: { indicadores: Indicadores }) {
  const { compras, produtos } = indicadores

  return (
    <div className="indicadores">
      <section className="indicador indicador--destaque" aria-label="Valor pago">
        <span className="indicador__rotulo">Valor pago</span>
        <span className="indicador__valor indicador__valor--destaque">{formatarMoeda(compras.soma_valor_final)}</span>
        <span className="indicador__detalhe">
          Bruto {formatarMoeda(compras.soma_valor_total)}
          {temDesconto(compras.soma_valor_desconto) && (
            <>
              {' '}
              · descontos <span className="desconto">{formatarDesconto(compras.soma_valor_desconto)}</span>
            </>
          )}
        </span>
      </section>

      <Indicador rotulo="Compras" valor={formatarInteiro(compras.quantidade)}>
        Ticket médio {formatarMoeda(compras.media_valor_final)}
      </Indicador>

      <Indicador
        rotulo="Descontos"
        valor={<span className={temDesconto(compras.soma_valor_desconto) ? 'desconto' : undefined}>{formatarDesconto(compras.soma_valor_desconto)}</span>}
      >
        <span className="indicador__linha">
          {formatarPercentual(compras.percentual_desconto)} do valor bruto · {formatarInteiro(compras.quantidade_com_desconto)}{' '}
          {compras.quantidade_com_desconto === 1 ? 'compra' : 'compras'}
        </span>
        <span className="indicador__linha">
          Média{' '}
          <span className={temDesconto(compras.media_valor_desconto) ? 'desconto' : undefined}>
            {formatarDesconto(compras.media_valor_desconto)}
          </span>
        </span>
      </Indicador>

      <Indicador rotulo="Clientes" valor={formatarInteiro(compras.quantidade_clientes)}>
        Média {formatarMoeda(compras.media_valor_final_por_cliente)} por cliente
      </Indicador>

      <Indicador rotulo="Produtos vendidos" valor={`${formatarInteiro(produtos.quantidade_vendida)} un.`}>
        Preço médio {formatarMoeda(produtos.valor_medio_unitario)}
      </Indicador>
    </div>
  )
}

function Indicador(props: { rotulo: string; valor: ReactNode; children: ReactNode }) {
  return (
    <section className="indicador" aria-label={props.rotulo}>
      <span className="indicador__rotulo">{props.rotulo}</span>
      <span className="indicador__valor">{props.valor}</span>
      <span className="indicador__detalhe">{props.children}</span>
    </section>
  )
}
