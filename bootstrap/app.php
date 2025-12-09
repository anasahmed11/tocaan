<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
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
        $middleware->append(App\Http\Middleware\SetLocale::class);
    })
    ->withExceptions(function ($exceptions) {

        $exceptions->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {

                $previous = $e->getPrevious();

                // If the 404 was caused by missing model
                if ($previous instanceof ModelNotFoundException) {
                    $model = class_basename($previous->getModel());

                    return response()->json([
                        'message' => __("$model not found"),
                    ], 404);
                }

                // Else: real route not found
                return response()->json([
                    'message' => __('Route not found'),
                ], 404);
            }
        });

    })->create();
