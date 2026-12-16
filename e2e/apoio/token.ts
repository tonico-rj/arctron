import { readFileSync } from 'node:fs'
import { join } from 'node:path'

/** Arquivo temporário com o token criado em preparar.ts */
export const ARQUIVO_TOKEN = join(import.meta.dirname, '..', '.token-e2e')

export function lerToken(): string {
  return readFileSync(ARQUIVO_TOKEN, 'utf8')
}
