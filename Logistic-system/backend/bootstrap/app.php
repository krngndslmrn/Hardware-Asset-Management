<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*'));

        // The React frontend reads `{ "error": "message" }` from every failed request.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                $message = collect($e->errors())->flatten()->first() ?? 'Invalid data.';
                return response()->json(['error' => $message], 422);
            }

            if ($e instanceof ModelNotFoundException || $e->getPrevious() instanceof ModelNotFoundException) {
                $model = class_basename($e instanceof ModelNotFoundException ? $e->getModel() : $e->getPrevious()->getModel());
                return response()->json(['error' => "$model not found."], 404);
            }

            if ($e instanceof NotFoundHttpException) {
                return response()->json(['error' => 'Not found.'], 404);
            }

            if ($e instanceof HttpExceptionInterface) {
                return response()->json(['error' => $e->getMessage() ?: 'Request failed.'], $e->getStatusCode());
            }

            report($e);
            return response()->json(
                ['error' => config('app.debug') ? $e->getMessage() : 'Server error'],
                500
            );
        });
    })->create();
