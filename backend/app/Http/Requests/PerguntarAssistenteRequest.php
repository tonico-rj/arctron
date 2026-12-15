<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerguntarAssistenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Os limites de tamanho controlam o custo de cada chamada ao modelo
        return [
            /**
             * Pergunta sobre as vendas.
             *
             * @example Quais foram os 3 produtos mais vendidos em dezembro?
             */
            'pergunta' => ['required', 'string', 'min:3', 'max:500'],
            /** Mensagens anteriores da conversa, da mais antiga para a mais recente (no máximo 20). */
            'historico' => ['nullable', 'array', 'max:20'],
            /** Quem escreveu a mensagem. */
            'historico.*.papel' => ['required', Rule::in(['usuario', 'assistente'])],
            /** Texto da mensagem. */
            'historico.*.texto' => ['required', 'string', 'max:4000'],
        ];
    }

    public function pergunta(): string
    {
        return trim($this->validated('pergunta'));
    }

    /**
     * @return list<array{papel: 'usuario'|'assistente', texto: string}>
     */
    public function historico(): array
    {
        return array_values(array_map(
            fn (array $m) => ['papel' => $m['papel'], 'texto' => $m['texto']],
            $this->validated('historico') ?? [],
        ));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'historico' => 'histórico',
            'historico.*.papel' => 'papel da mensagem',
            'historico.*.texto' => 'texto da mensagem',
        ];
    }
}
