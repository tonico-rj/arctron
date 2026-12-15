<?php

namespace App\Assistente\Gemini;

use App\Assistente\AssistenteIndisponivel;
use App\Assistente\FerramentasVendas;
use App\Assistente\ProvedorAssistente;
use App\Assistente\RespostaAssistente;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Assistente com a API do Gemini (generateContent com function calling).
 */
class ProvedorGemini implements ProvedorAssistente
{
    public function __construct(
        private ?string $chave,
        private string $modelo,
        private string $url,
        private int $maximoIteracoes,
    ) {}

    public function configurado(): bool
    {
        return filled($this->chave);
    }

    public function modelo(): string
    {
        return $this->modelo;
    }

    public function responder(string $instrucoes, array $conversa, FerramentasVendas $ferramentas): RespostaAssistente
    {
        if (! $this->configurado()) {
            throw new AssistenteIndisponivel('O assistente não está configurado: defina GEMINI_API_KEY no backend/.env.');
        }

        $conteudos = array_map(fn (array $mensagem) => [
            'role' => $mensagem['papel'] === 'usuario' ? 'user' : 'model',
            'parts' => [['text' => $mensagem['texto']]],
        ], $conversa);
        $declaracoes = array_map(fn (array $f) => [
            'name' => $f['nome'],
            'description' => $f['descricao'],
            'parameters' => $f['parametros'],
        ], $ferramentas->definicoes());
        $usadas = [];

        // Ciclo de ferramentas: o modelo pede consultas até ter dados para responder.
        // O limite evita um ciclo sem fim (e custo) se o modelo insistir em chamar funções.
        for ($iteracao = 0; $iteracao < $this->maximoIteracoes; $iteracao++) {
            $conteudo = $this->gerar($instrucoes, $conteudos, $declaracoes);
            $partes = $conteudo['parts'] ?? [];
            $chamadas = array_values(array_filter($partes, fn (array $p) => isset($p['functionCall'])));

            if ($chamadas === []) {
                return new RespostaAssistente($this->textoFinal($partes), $usadas);
            }

            // O conteúdo do modelo volta exatamente como chegou: as partes podem
            // trazer thoughtSignature, que o Gemini exige de volta na próxima chamada
            $conteudos[] = $conteudo;
            $respostas = [];
            foreach ($chamadas as $parte) {
                $chamada = $parte['functionCall'];
                $argumentos = is_array($chamada['args'] ?? null) ? $chamada['args'] : [];
                $usadas[] = ['nome' => $chamada['name'], 'argumentos' => $argumentos];
                $respostas[] = ['functionResponse' => array_filter([
                    'id' => $chamada['id'] ?? null,
                    'name' => $chamada['name'],
                    'response' => $ferramentas->executar($chamada['name'], $argumentos),
                ], fn ($valor) => $valor !== null)];
            }
            $conteudos[] = ['role' => 'user', 'parts' => $respostas];
        }

        throw new AssistenteIndisponivel('O assistente não chegou a uma resposta. Tente reformular a pergunta.');
    }

    /**
     * @param  list<array<string, mixed>>  $conteudos
     * @param  list<array<string, mixed>>  $declaracoes
     * @return array<string, mixed> conteúdo (role + parts) do primeiro candidato
     */
    private function gerar(string $instrucoes, array $conteudos, array $declaracoes): array
    {
        try {
            $resposta = Http::withHeaders(['x-goog-api-key' => (string) $this->chave])
                ->acceptJson()
                ->timeout(60)
                // O plano gratuito responde 503 em picos de demanda; vale tentar de novo.
                // 429 (cota) não: repetir só gastaria mais cota.
                ->retry(3, 1000, fn (Throwable $erro) => $erro instanceof ConnectionException
                    || ($erro instanceof RequestException && in_array($erro->response->status(), [500, 503], true)), throw: false)
                ->post("{$this->url}/models/{$this->modelo}:generateContent", [
                    'systemInstruction' => ['parts' => [['text' => $instrucoes]]],
                    'contents' => $conteudos,
                    'tools' => [['functionDeclarations' => $declaracoes]],
                ]);
        } catch (ConnectionException) {
            throw new AssistenteIndisponivel('Não foi possível falar com o Gemini. Verifique a conexão e tente de novo.');
        }

        if ($resposta->failed()) {
            throw $this->erroDaApi($resposta);
        }

        $candidato = $resposta->json('candidates.0');
        if (! is_array($candidato) || ! is_array($candidato['content'] ?? null)) {
            Log::warning('Gemini respondeu sem conteúdo', ['corpo' => $resposta->json()]);
            throw new AssistenteIndisponivel('O Gemini não devolveu uma resposta para esta pergunta. Tente reformulá-la.');
        }

        return $candidato['content'];
    }

    private function erroDaApi(Response $resposta): AssistenteIndisponivel
    {
        // O detalhe vai para o log; o usuário recebe uma mensagem que sabe interpretar
        Log::warning('Erro da API do Gemini', ['status' => $resposta->status(), 'corpo' => $resposta->json() ?? $resposta->body()]);

        return new AssistenteIndisponivel(match (true) {
            $resposta->status() === 429 => 'Limite de uso do Gemini atingido (plano gratuito). Aguarde um minuto e tente de novo.',
            in_array($resposta->status(), [401, 403], true) => 'A chave do Gemini foi recusada. Confira GEMINI_API_KEY no backend/.env.',
            $resposta->status() === 404 => "O modelo \"{$this->modelo}\" não foi encontrado. Confira GEMINI_MODELO no backend/.env.",
            default => 'O Gemini está indisponível no momento. Tente de novo em instantes.',
        });
    }

    /**
     * @param  list<array<string, mixed>>  $partes
     */
    private function textoFinal(array $partes): string
    {
        // Partes com "thought" são o raciocínio do modelo, não a resposta
        $texto = collect($partes)
            ->reject(fn (array $p) => ($p['thought'] ?? false) === true)
            ->pluck('text')
            ->filter(fn ($t) => is_string($t))
            ->implode('');

        return trim($texto) !== '' ? trim($texto) : 'Não consegui formular uma resposta. Tente reformular a pergunta.';
    }
}
