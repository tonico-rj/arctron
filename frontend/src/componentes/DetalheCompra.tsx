import { useEffect, useRef } from 'react'
import { useCompra } from '../api/consultas'
import {
  formatarCpf,
  formatarDataHora,
  formatarDesconto,
  formatarInteiro,
  formatarMoeda,
  temDesconto,
} from '../formatacao'
import './DetalheCompra.css'

/**
 * Detalhe de uma compra em uma janela modal (<dialog> nativo: fecha com Esc
 * e mantém o foco dentro da janela enquanto aberta).
 */
export function DetalheCompra({ id, aoFechar }: { id: number | null; aoFechar: () => void }) {
  const janela = useRef<HTMLDialogElement>(null)
  const { data: compra, error } = useCompra(id)

  useEffect(() => {
    const elemento = janela.current
    if (!elemento) return
    if (id !== null && !elemento.open) elemento.showModal?.()
    if (id === null && elemento.open) elemento.close?.()
  }, [id])

  return (
    <dialog ref={janela} className="detalhe-compra" onClose={aoFechar} aria-labelledby="detalhe-compra-titulo">
      <header className="detalhe-compra__cabecalho">
        <h2 id="detalhe-compra-titulo">Compra {compra?.codigo_referencia ?? ''}</h2>
        <button type="button" className="botao botao--discreto" onClick={aoFechar} aria-label="Fechar">
          ✕
        </button>
      </header>

      {error && <p role="alert">Não foi possível carregar a compra: {error.message}</p>}
      {!compra && !error && <p role="status">Carregando…</p>}

      {compra && (
        <>
          <dl className="detalhe-compra__dados">
            <div>
              <dt>Data</dt>
              <dd>{formatarDataHora(compra.data_compra)}</dd>
            </div>
            <div>
              <dt>Origem</dt>
              <dd>{compra.origem === 'woocommerce' ? 'WooCommerce' : 'API'}</dd>
            </div>
            <div>
              <dt>Cliente</dt>
              <dd>
                {compra.cliente.nome}
                <br />
                <span className="texto-secundario">
                  {compra.cliente.email} · CPF {formatarCpf(compra.cliente.cpf)}
                </span>
              </dd>
            </div>
            <div>
              <dt>Localização</dt>
              <dd>{[compra.cliente.cidade, compra.cliente.uf].filter(Boolean).join(' - ') || 'Não informada'}</dd>
            </div>
            {compra.observacoes && (
              <div className="detalhe-compra__largo">
                <dt>Observações</dt>
                <dd>{compra.observacoes}</dd>
              </div>
            )}
          </dl>

          <table className="tabela-simples">
            <thead>
              <tr>
                <th>Produto</th>
                <th className="numero">Qtd.</th>
                <th className="numero">Valor unitário</th>
                <th className="numero">Total</th>
              </tr>
            </thead>
            <tbody>
              {compra.produtos.map((item) => (
                <tr key={item.id}>
                  <td>{item.nome}</td>
                  <td className="numero">{formatarInteiro(item.quantidade)}</td>
                  <td className="numero">{formatarMoeda(item.valor_unitario)}</td>
                  <td className="numero">{formatarMoeda(item.valor_total)}</td>
                </tr>
              ))}
            </tbody>
            <tfoot>
              <tr>
                <td colSpan={3}>Subtotal</td>
                <td className="numero">{formatarMoeda(compra.valor_total)}</td>
              </tr>
              <tr>
                <td colSpan={3}>Desconto</td>
                <td className={`numero${temDesconto(compra.valor_desconto) ? ' desconto' : ''}`}>
                  {formatarDesconto(compra.valor_desconto)}
                </td>
              </tr>
              <tr className="detalhe-compra__total">
                <td colSpan={3}>Total pago</td>
                <td className="numero">{formatarMoeda(compra.valor_final)}</td>
              </tr>
            </tfoot>
          </table>
        </>
      )}
    </dialog>
  )
}
