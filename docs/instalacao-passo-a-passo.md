# Instalação passo a passo e teste do zero

Roteiro detalhado para baixar o projeto do GitHub e subir tudo do zero, conferindo cada
parte: ambiente, dados de demonstração, testes, compra de ponta a ponta com fila e
e-mail, loja WooCommerce e assistente de IA. Leva de 15 a 30 minutos, contando a loja e
o assistente (ambos opcionais).

Os comandos `docker compose` e `git` são iguais em Windows, macOS e Linux. Os blocos
mostram **PowerShell** (Windows); onde o comando muda, há a versão para **Linux/macOS**.
Em todos os passos, `<pasta>` é um espaço reservado: troque pelo caminho da sua máquina.

**É a primeira vez que baixa o projeto?** Pule os passos **1** e **3**: eles só servem
a quem já tem outra cópia do projeto rodando.

## Antes de começar: dois cuidados (só se já existe outra cópia rodando)

1. **O nome do projeto Docker é fixo.** O `docker-compose.yml` declara `name: arctron`,
   então uma segunda pasta usaria os **mesmos volumes** da primeira (banco, dependências,
   loja) e o teste não seria do zero. Por isso o passo 3 cria um `.env` com outro nome de
   projeto. **Não pule esse passo se houver outra cópia.**
2. **As portas são as mesmas.** Com a outra cópia ligada, a nova não sobe (8000, 5173,
   3307, 15672, 8025 e 8081 ficam ocupadas). Por isso o passo 1 a desliga.

## 1. Desligar a cópia que já está rodando (opcional, sem apagar nada)

```powershell
cd <pasta-da-copia-atual>
docker compose --profile woocommerce down
docker compose ps
```

O `docker compose ps` deve ficar vazio. O `down` **sem `-v`** remove só os containers:
o banco, a fila e a loja continuam guardados nos volumes. Não precisa fechar o
Docker Desktop.

## 2. Clonar o projeto

```powershell
cd <pasta-onde-quer-clonar>
git clone https://github.com/tonico-rj/arctron.git arctron-teste
cd arctron-teste
```

Anote a hora de início para medir a primeira subida.

## 3. Isolar o projeto (opcional; obrigatório se existe outra cópia)

PowerShell:

```powershell
Set-Content -Path .env -Value 'COMPOSE_PROJECT_NAME=arctron-teste' -Encoding ascii
docker compose config | Select-String '^name:'
```

Linux/macOS:

```sh
echo 'COMPOSE_PROJECT_NAME=arctron-teste' > .env
docker compose config | grep '^name:'
```

**Deve aparecer `name: arctron-teste`.** Se aparecer `name: arctron`, **pare**: o
`.env` não foi lido (confira se está na raiz da pasta clonada, ao lado do
`docker-compose.yml`).

## 4. Subir o ambiente

```powershell
docker compose up -d --build
docker compose logs -f api
```

Na primeira vez o `api` instala as dependências, cria o `backend/.env`, gera a chave
e roda as migrations. Quando aparecer `[preparacao] Aplicação pronta.`, aperte
`Ctrl+C` (isso só sai dos logs, não desliga nada). Depois:

```powershell
docker compose ps
```

**Esperado:** todos `Up`, com `api`, `mysql`, `rabbitmq` e `mailpit` como `healthy`.
Tempo típico: de 1 a 5 minutos.

## 5. Conferir que está no ar

| O que abrir                     | Esperado                                                                                      |
| ------------------------------- | --------------------------------------------------------------------------------------------- |
| http://localhost:5173           | Painel abre, com "✓ API conectada" no canto superior direito (ainda sem dados)                |
| http://localhost:8000/api/saude | `"status":"ok"`, com banco e fila "Conectado"                                                 |
| http://localhost:8000/docs/api  | Documentação (Swagger) com os grupos Compras, Indicadores, Integrações, Assistente e Ambiente |
| http://localhost:8025           | Mailpit abre (caixa vazia)                                                                    |
| http://localhost:15672          | Painel do RabbitMQ (`arctron` / `secret`)                                                     |

## 6. Dados de demonstração

```powershell
docker compose exec api php artisan migrate:fresh --seed
```

Atualize o painel: ele deve mostrar **50 compras**, com gráficos, ranking, mapa e,
na aba **Clientes**, as faixas de dias sem comprar.

Se o número for menor, confira se há **filtro ativo** (Estado, Período ou Busca): os
filtros ficam na URL e valem para os cartões e gráficos. Clique em **Limpar filtros**.
Os estados dos clientes são sorteados a cada `--seed`; as 50 compras e os 23 clientes
são fixos.

## 7. Testes automáticos

```powershell
docker compose exec api php artisan test
docker compose exec frontend npm test
```

**Esperado:** `186 passed` no backend e `62 passed` no frontend. O banco de testes
(`arctron_teste`) é criado sozinho na primeira subida do MySQL.

Opcional, os testes de ponta a ponta no navegador (a primeira vez baixa a imagem do
Playwright, cerca de 2,6 GB):

```powershell
docker compose --profile e2e run --rm e2e
```

**Esperado:** `4 passed` com a loja no ar, ou `3 passed, 1 skipped` sem ela (a jornada
completa, da loja ao assistente, só roda com a loja). Os testes apagam, no fim, as compras
que registraram, e as capturas da jornada ficam em `e2e\capturas`. O relatório fica
em `e2e\relatorio\index.html`: abra com `start e2e\relatorio\index.html` (a sugestão
`npx playwright show-report` que aparece no fim vale só dentro do container; veja
[docs/testes.md](testes.md#ponta-a-ponta-4-testes)).

Opcional, as verificações que o CI faz:

```powershell
docker compose exec api vendor/bin/pint --test
docker compose exec api vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec frontend sh -c "npm run build && npm run lint"
```

## 8. Uma compra de ponta a ponta (API, fila e e-mail)

1. Gere um token e copie o valor exibido:
   ```powershell
   docker compose exec api php artisan api:gerar-token teste
   ```
2. Em http://localhost:8000/docs/api, abra **Registrar uma compra**, clique em **Try it**,
   cole o token no campo **Token**, troque o `codigo_referencia` para `TESTE-1` e envie.
   **Esperado: 201.**
3. Envie de novo, sem mudar nada. **Esperado: 200** com `"duplicada": true`.
4. Em http://localhost:8025, deve ter chegado o e-mail **"Compra TESTE-1 confirmada"**
   (ele passa pela fila: API, RabbitMQ, worker e Mailpit).
5. Atualize o painel: a compra já aparece e os totais mudaram.

## 9. Loja WooCommerce (opcional; a primeira vez leva alguns minutos)

```powershell
docker compose --profile woocommerce up -d
docker compose logs -f woocommerce-cli
```

Quando aparecer **"Loja pronta"**, aperte `Ctrl+C` e:

> Se outra loja já esteve aberta neste navegador em `localhost:8081`, use uma **janela
> anônima**: o cookie de sessão é o mesmo para qualquer loja nesse endereço e pode
> atrapalhar o cadastro e o login na loja nova.

1. Abra http://localhost:8081/minha-conta e entre com `ana.ribeiro@exemplo.com` /
   `arctron123` (loja em português, com o checkout já preenchido).
2. Coloque um **Tênis** no carrinho, aplique o cupom `CALCADOS15` e finalize.
3. Em alguns segundos a compra aparece no painel como `WC-<número>`, com o desconto em
   vermelho, e o e-mail de confirmação chega ao Mailpit.

## 10. Assistente de IA (opcional)

1. Abra http://localhost:5173/assistente: deve avisar que **não está configurado**
   (a pasta nova ainda não tem a chave).
2. Abra o arquivo `backend/.env` da pasta clonada no editor, procure a linha
   `GEMINI_API_KEY=` que **já existe** (perto do fim do arquivo), preencha-a com a sua
   chave (gratuita, em https://aistudio.google.com) e salve. Não crie uma segunda linha
   com o mesmo nome: se a variável se repetir, o Laravel usa a última, e uma linha
   vazia no fim anularia a sua. Não precisa reiniciar nada.
3. Atualize a página e clique numa pergunta pronta. **Esperado:** resposta em português
   e a linha "Consultou: ...". Não cole a chave em chats, prints ou no Git.

## Resultado

Marque cada item e anote o que falhar:

| #   | Item                                                         | OK? |
| --- | ------------------------------------------------------------ | --- |
| 3   | Nome do projeto isolado (`arctron-teste`), se havia outra cópia |     |
| 4   | Ambiente sobe sem passos manuais (tempo: \_\_\_\_ min)       |     |
| 5   | Painel, API, Swagger, Mailpit e RabbitMQ abrem               |     |
| 6   | `migrate:fresh --seed` e painel com 50 compras               |     |
| 7   | 186 testes no backend e 62 no frontend                       |     |
| 8   | Compra: 201, depois 200 e e-mail no Mailpit                  |     |
| 9   | Loja: pedido vira compra no painel                           |     |
| 10  | Assistente responde com a chave                              |     |

Se algo falhar, guarde a saída destes comandos (sem senhas ou chaves) para
diagnosticar:

```powershell
docker compose ps
docker compose logs --tail 60 api fila nginx frontend mysql
```

## Limpeza

**Atenção:** o `down -v` apaga os volumes do projeto da pasta em que for executado.
Confirme o nome antes: se havia outra cópia rodando e o nome mostrado for `arctron`,
**não use `-v`**, ou você apagaria o banco dela.

PowerShell:

```powershell
cd <pasta-onde-clonou>\arctron-teste
docker compose config | Select-String '^name:'      # confira o nome do projeto
docker compose --profile woocommerce down -v
cd ..
Remove-Item -Recurse -Force arctron-teste
```

Linux/macOS:

```sh
cd <pasta-onde-clonou>/arctron-teste
docker compose config | grep '^name:'               # confira o nome do projeto
docker compose --profile woocommerce down -v
cd .. && rm -rf arctron-teste
```

Se você desligou outra cópia no passo 1, volte a ela e rode
`docker compose --profile woocommerce up -d`: os dados de antes continuam lá, porque os
volumes dela nunca foram tocados.
