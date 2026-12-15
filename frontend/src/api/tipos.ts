// Tipos das respostas da API Laravel (ver http://localhost:8000/docs/api).
// Valores monetários chegam como string com 2 casas ("250.00").

export type Dinheiro = string

export type OrigemCompra = 'api' | 'woocommerce'

export interface Cliente {
  id: number
  nome: string
  email: string
  cpf: string
  cidade: string | null
  uf: string | null
}

export interface ItemCompra {
  id: number
  nome: string
  quantidade: number
  valor_unitario: Dinheiro
  valor_total: Dinheiro
}

export interface Compra {
  id: number
  codigo_referencia: string
  valor_total: Dinheiro
  valor_desconto: Dinheiro
  valor_final: Dinheiro
  data_compra: string
  observacoes: string | null
  origem: OrigemCompra
  cliente: Cliente
  produtos: ItemCompra[]
  criado_em: string | null
}

export interface RespostaPaginada<T> {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number | null
    to: number | null
  }
}

export interface Indicadores {
  compras: {
    quantidade: number
    quantidade_clientes: number
    quantidade_com_desconto: number
    soma_valor_total: Dinheiro
    media_valor_total: Dinheiro
    soma_valor_desconto: Dinheiro
    media_valor_desconto: Dinheiro
    soma_valor_final: Dinheiro
    media_valor_final: Dinheiro
    media_valor_final_por_cliente: Dinheiro
  }
  produtos: {
    quantidade_produtos_distintos: number
    quantidade_vendida: number
    soma_valor_total: Dinheiro
    valor_medio_unitario: Dinheiro
  }
  por_cliente: {
    cliente: Pick<Cliente, 'id' | 'nome' | 'cidade' | 'uf'>
    quantidade_compras: number
    soma_valor_total: Dinheiro
    soma_valor_final: Dinheiro
    media_valor_final: Dinheiro
  }[]
  por_produto: {
    produto: { id: number; nome: string }
    quantidade_compras: number
    quantidade_vendida: number
    soma_valor_total: Dinheiro
    media_valor_por_compra: Dinheiro
    valor_medio_unitario: Dinheiro
  }[]
  por_uf: {
    uf: string | null
    quantidade_compras: number
    soma_valor_final: Dinheiro
  }[]
  por_mes: {
    mes: string
    quantidade_compras: number
    soma_valor_total: Dinheiro
    soma_valor_desconto: Dinheiro
    soma_valor_final: Dinheiro
  }[]
}
