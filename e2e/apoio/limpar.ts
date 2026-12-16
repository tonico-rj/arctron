import { rmSync } from 'node:fs'
import { conectar, EMAIL_USUARIO, PREFIXO } from './banco'
import { ARQUIVO_TOKEN } from './token'

/**
 * Apaga tudo o que os testes gravaram, para não misturar com os dados de
 * demonstração: compras com o prefixo E2E- (os itens saem em cascata), o
 * cliente e os produtos que ficaram sem compras, o token e o usuário técnico.
 * O cache dos indicadores também é descartado, para o painel não exibir
 * números com a compra de teste.
 */
export default async function limpar() {
  rmSync(ARQUIVO_TOKEN, { force: true })

  const banco = await conectar()
  try {
    await banco.execute('DELETE FROM compras WHERE codigo_referencia LIKE ?', [`${PREFIXO}%`])
    await banco.execute(
      'DELETE FROM clientes WHERE nome LIKE ? AND NOT EXISTS (SELECT 1 FROM compras WHERE compras.cliente_id = clientes.id)',
      [`${PREFIXO}%`],
    )
    await banco.execute(
      'DELETE FROM produtos WHERE nome LIKE ? AND NOT EXISTS (SELECT 1 FROM itens_compra WHERE itens_compra.produto_id = produtos.id)',
      [`${PREFIXO}%`],
    )
    await banco.execute(
      `DELETE FROM personal_access_tokens
       WHERE tokenable_id IN (SELECT id FROM users WHERE email = ?)`,
      [EMAIL_USUARIO],
    )
    await banco.execute('DELETE FROM users WHERE email = ?', [EMAIL_USUARIO])
    await banco.execute("DELETE FROM cache WHERE `key` LIKE '%indicadores:%'")
  } finally {
    await banco.end()
  }
}
