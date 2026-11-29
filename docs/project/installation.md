# Installation

## Requirements

- Laravel 12 or later
- PHP 8.2 or later

## Installation

### Part 1:  Composer

From the root of your Laravel application, run:

```bash
composer require floor9design/laravel-json-api-exceptions
```

### Part 2: Registration

Register the package’s ExceptionRenderer in the withExceptions block in `bootstrap/app.php`.

For example:

```php
<?php

use Floor9design\LaravelJsonApiExceptions\Support\Api\ExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return app(ExceptionRenderer::class)->render($request, $e);
            }

            return null;
        });
    })->create();
```

