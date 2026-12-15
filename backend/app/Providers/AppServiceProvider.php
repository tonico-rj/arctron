<?php

namespace App\Providers;

use App\Assistente\Gemini\ProvedorGemini;
use App\Assistente\ProvedorAssistente;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Provedor do assistente de IA escolhido no .env (ASSISTENTE_PROVEDOR)
        $this->app->bind(ProvedorAssistente::class, fn () => match (config('services.assistente.provedor')) {
            'gemini' => new ProvedorGemini(
                chave: config('services.gemini.chave'),
                modelo: config('services.gemini.modelo'),
                url: config('services.gemini.url'),
                maximoIteracoes: (int) config('services.assistente.maximo_iteracoes'),
            ),
            default => throw new InvalidArgumentException('ASSISTENTE_PROVEDOR desconhecido: '.config('services.assistente.provedor')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limite de envio de compras por token (ou por IP, se não autenticado)
        RateLimiter::for('ingestao', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        // Perguntas ao assistente de IA: cada uma consome cota do provedor
        RateLimiter::for('assistente', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // A documentação é pública em todos os ambientes (por padrão o Scramble
        // a exibe só em "local"): ela descreve a API, não expõe dados.
        Gate::define('viewApiDocs', fn ($usuario = null) => true);

        // Documentação (Swagger/OpenAPI em /docs/api): declara o token Bearer.
        // Rotas públicas são marcadas com @unauthenticated nos controllers.
        Scramble::configure()->withDocumentTransformers(function (OpenApi $openApi) {
            $openApi->secure(
                SecurityScheme::http('bearer')
                    ->as('token')
                    ->setDescription('Token gerado com: php artisan api:gerar-token <sistema>')
            );
        });
    }
}
