<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Exemplos da documentação (/docs/api). Sem eles, a interface preenche os enums com LOW.
    private const DOC_BODY_EXAMPLES = [
        'plants.store' => self::PLANT_EXAMPLE,
        'plants.update' => self::PLANT_EXAMPLE,
        'analyses.store' => [
            'plantId' => 1,
            'environment' => ['temperature' => 32, 'humidity' => 35, 'luminosity' => 'DIRECT'],
        ],
    ];

    private const PLANT_EXAMPLE = [
        'name' => 'Costela-de-adão',
        'species' => 'Monstera deliciosa',
        'parameters' => [
            'temperature' => ['min' => 20, 'max' => 30],
            'humidity' => ['min' => 60, 'max' => 80],
            'luminosity' => 'INDIRECT',
        ],
    ];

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
        // Documentação aberta em qualquer ambiente, como a própria API.
        Gate::define('viewApiDocs', fn ($user = null) => true);

        Scramble::configure()->withOperationTransformers(function (Operation $operation, RouteInfo $route) {
            $example = self::DOC_BODY_EXAMPLES[$route->route->getName()] ?? null;
            $body = $operation->requestBodyObject;

            if ($example && $body instanceof RequestBodyObject) {
                $body->content['application/json'] = $body->getContent('application/json')->setExample($example);
            }
        });

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('app.api_rate_limit'))
            ->by($request->ip())
            ->response(fn (Request $request, array $headers) => response()->json(
                ['message' => 'Muitas requisições. Aguarde um minuto e tente de novo.'],
                429,
                $headers,
            )));
    }
}
