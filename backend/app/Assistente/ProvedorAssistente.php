<?php

namespace App\Assistente;

/**
 * Modelo de linguagem usado pelo assistente de vendas.
 *
 * Cada provedor (Gemini, Claude...) traduz a conversa e as ferramentas para o
 * formato da sua API e conduz o ciclo "modelo pede ferramenta -> executamos ->
 * devolvemos o resultado" até ter a resposta final. Trocar de provedor é só
 * criar outra implementação e mudar ASSISTENTE_PROVEDOR no .env.
 */
interface ProvedorAssistente
{
    public function configurado(): bool;

    /** Nome do modelo exibido na interface (ex.: gemini-3.5-flash-lite). */
    public function modelo(): string;

    /**
     * @param  list<array{papel: 'usuario'|'assistente', texto: string}>  $conversa  a última mensagem é a pergunta atual
     *
     * @throws AssistenteIndisponivel
     */
    public function responder(string $instrucoes, array $conversa, FerramentasVendas $ferramentas): RespostaAssistente;
}
