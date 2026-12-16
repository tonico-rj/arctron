import net from 'node:net'

/**
 * A loja gera links para http://localhost:8081 (o endereço que a pessoa usa no
 * navegador). Dentro do container do teste, "localhost:8081" não existe: este
 * encaminhamento repassa a porta para o serviço "woocommerce", e o navegador
 * do teste vê a loja como alguém de fora veria.
 */
export const URL_LOJA = 'http://localhost:8081'
const HOST_LOJA = process.env.HOST_LOJA ?? 'woocommerce'

export function encaminharLoja(): net.Server {
  return net
    .createServer((entrada) => {
      const saida = net.connect(80, HOST_LOJA)
      entrada.pipe(saida)
      saida.pipe(entrada)
      entrada.on('error', () => saida.destroy())
      saida.on('error', () => entrada.destroy())
    })
    .listen(8081)
}

/** A loja só sobe com o perfil "woocommerce"; sem ela, o teste da jornada é pulado */
export async function lojaNoAr(): Promise<boolean> {
  try {
    const resposta = await fetch(`http://${HOST_LOJA}/`, { redirect: 'manual', signal: AbortSignal.timeout(5_000) })
    return resposta.status < 500
  } catch {
    return false
  }
}
