<?php

use App\Support\ApiProblem;
use App\Support\Jwt\JwtConfigurationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/health',
        apiPrefix: 'v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies, headers: Request::HEADER_X_FORWARDED_FOR);
        }

        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);

        $exceptions->render(fn (ValidationException $e, Request $request) => ApiProblem::make(
            422,
            'The given data was invalid.',
            'Unprocessable Content',
            ['errors' => $e->errors()],
        ));

        $exceptions->render(fn (AuthenticationException $e, Request $request) => ApiProblem::make(401, 'Unauthenticated.'));

        $exceptions->render(function (JwtConfigurationException $e, Request $request) {
            report($e);

            return ApiProblem::make(503, 'Authentication unavailable.');
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $status = $e->getStatusCode();
            $detail = $e->getMessage();

            return ApiProblem::make($status, $detail !== '' ? $detail : 'An error occurred.', null, [], $e->getHeaders());
        });
    })->create();
