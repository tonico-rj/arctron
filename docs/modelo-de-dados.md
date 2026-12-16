# Modelo de dados

Diagrama entidade-relacionamento das tabelas do domínio (`clientes`, `produtos`,
`compras` e `itens_compra`) e as regras que o próprio banco garante. As migrations estão
em [backend/database/migrations](../backend/database/migrations). As tabelas `users`,
`personal_access_tokens`, `jobs`, `failed_jobs` e `cache` são do Laravel e não aparecem
no diagrama.

## Diagrama (DER)

```mermaid
erDiagram
    clientes ||--o{ compras : "faz"
    compras ||--|{ itens_compra : "contém"
    produtos ||--o{ itens_compra : "aparece em"

    clientes {
        bigint id PK
        varchar nome "150"
        varchar email "150, indexado"
        char cpf UK "11 dígitos, identifica o cliente"
        varchar cidade "opcional"
        char uf "opcional, indexado"
        timestamp created_at
        timestamp updated_at
    }

    produtos {
        bigint id PK
        varchar nome UK "150"
        timestamp created_at
        timestamp updated_at
    }

    compras {
        bigint id PK
        varchar codigo_referencia UK "100, impede compra duplicada"
        bigint cliente_id FK
        decimal valor_total "12,2, indexado"
        decimal valor_desconto "12,2, padrão 0"
        decimal valor_final "12,2, GERADO: valor_total - valor_desconto"
        datetime data_compra "indexado"
        text observacoes "opcional"
        varchar origem "api ou woocommerce"
        timestamp created_at
        timestamp updated_at
    }

    itens_compra {
        bigint id PK
        bigint compra_id FK
        bigint produto_id FK
        int quantidade "maior que 0"
        decimal valor_unitario "12,2, preço praticado na compra"
        decimal valor_total "12,2, GERADO: quantidade x valor_unitario"
        timestamp created_at
        timestamp updated_at
    }
```

Leitura do diagrama: um cliente faz várias compras, uma compra tem vários itens, e cada
item aponta para um produto. `PK` é a chave primária, `FK` a chave estrangeira e `UK` um
índice único.

## O que o banco garante

| Regra | Como é garantida |
|-------|------------------|
| A mesma compra não é processada duas vezes | `UNIQUE` em `compras.codigo_referencia` |
| Um cliente por CPF | `UNIQUE` em `clientes.cpf`; compras do mesmo CPF reaproveitam o cadastro |
| Um produto por nome | `UNIQUE` em `produtos.nome` |
| Um produto aparece uma vez por compra | `UNIQUE (compra_id, produto_id)`; as quantidades são somadas |
| Valores nunca negativos | `CHECK` em `valor_total`, `valor_desconto` e `valor_unitario` |
| Quantidade maior que zero | `CHECK (quantidade > 0)` |
| Desconto nunca maior que o total | `CHECK (valor_desconto <= valor_total)`; por consequência, `valor_final` nunca é negativo |
| `valor_final` e o total do item sempre consistentes | Colunas geradas pelo MySQL (`STORED`): não são preenchíveis pela aplicação |
| Histórico preservado | `compras.cliente_id` e `itens_compra.produto_id` usam `RESTRICT`: não dá para apagar um cliente ou produto com compras |
| Item não existe sem a compra | `itens_compra.compra_id` usa `CASCADE`: apagar a compra remove os itens |

## Decisões por trás do desenho

- **Dinheiro em `DECIMAL(12,2)`, sempre positivo.** O desconto é exibido negativo e em
  vermelho só na tela. As somas são feitas em SQL, não em PHP.
  Veja a [decisão 002](decisoes/002-valores-monetarios.md).
- **O preço fica no item, não no produto.** O mesmo produto pode ter preços diferentes
  em compras diferentes, e o histórico não muda quando o preço muda.
- **Cidade e UF no cliente, e não na compra.** Alimentam o mapa de vendas por estado.
  A contrapartida é que, se o cliente se mudar, as compras antigas "mudam" de cidade
  junto. Veja a [decisão 003](decisoes/003-localizacao-do-cliente.md).
- **Índices nas colunas dos filtros** (`data_compra`, `valor_total`, `valor_final`,
  `email`, `uf`), que são as usadas na listagem e nos indicadores.
- **Nomes em português**, como as tabelas do enunciado (`purchases`, `products` e
  `customers`) aparecem no projeto: `compras`, `produtos` e `clientes`.
