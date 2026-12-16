import { createHash, randomBytes } from 'node:crypto'
import { writeFileSync } from 'node:fs'
import type mysql from 'mysql2/promise'
import { conectar, EMAIL_USUARIO } from './banco'
import { ARQUIVO_TOKEN } from './token'

const URL_PAINEL = process.env.URL_PAINEL ?? 'http://frontend:5173'
const URL_API = process.env.URL_API ?? 'http://nginx'

/** Espera o painel e a API responderem (na primeira subida o Vite ainda instala as dependências) */
async function aguardar(url: string, nome: string) {
  const limite = Date.now() + 180_000
  while (Date.now() < limite) {
    try {
      if ((await fetch(url)).ok) return
    } catch {
      // ainda subindo
    }
    await new Promise((resolver) => setTimeout(resolver, 2_000))
  }
  throw new Error(`${nome} não respondeu em ${url}`)
}

/**
 * Cria um usuário técnico e um token de acesso para POST /api/compras, como
 * o comando "php artisan api:gerar-token" faria. O token é gravado do mesmo
 * jeito que o Sanctum grava: só o SHA-256 do segredo vai para o banco.
 */
export default async function preparar() {
  await aguardar(`${URL_API}/api/saude`, 'A API')
  await aguardar(URL_PAINEL, 'O painel')

  const banco = await conectar()
  try {
    await banco.execute(
      `INSERT INTO users (name, email, password, created_at, updated_at)
       VALUES ('Integração e2e', ?, '!', NOW(), NOW())
       ON DUPLICATE KEY UPDATE updated_at = NOW()`,
      [EMAIL_USUARIO],
    )
    const [usuarios] = await banco.query<mysql.RowDataPacket[]>('SELECT id FROM users WHERE email = ?', [EMAIL_USUARIO])
    const segredo = randomBytes(32).toString('hex')
    const [resultado] = await banco.execute<mysql.ResultSetHeader>(
      `INSERT INTO personal_access_tokens (tokenable_type, tokenable_id, name, token, abilities, created_at, updated_at)
       VALUES (?, ?, 'e2e', ?, '["*"]', NOW(), NOW())`,
      ['App\\Models\\User', usuarios[0].id, createHash('sha256').update(segredo).digest('hex')],
    )
    writeFileSync(ARQUIVO_TOKEN, `${resultado.insertId}|${segredo}`)
  } finally {
    await banco.end()
  }
}
