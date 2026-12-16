import mysql from 'mysql2/promise'

/** Conexão com o mesmo MySQL da API (variáveis do serviço "e2e" no Compose) */
export function conectar() {
  return mysql.createConnection({
    host: process.env.DB_HOST ?? 'mysql',
    database: process.env.DB_DATABASE ?? 'arctron',
    user: process.env.DB_USERNAME ?? 'arctron',
    password: process.env.DB_PASSWORD ?? 'secret',
  })
}

/** Tudo o que o teste grava leva este prefixo, para ser apagado no fim */
export const PREFIXO = 'E2E-'
export const EMAIL_USUARIO = 'e2e@integracao.arctron.local'
