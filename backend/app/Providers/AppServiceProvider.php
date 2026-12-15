<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limite de envio de compras por token (ou por IP, se não autenticado)
        RateLimiter::for('ingestao', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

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
