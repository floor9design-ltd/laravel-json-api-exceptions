# Extending the application renderer

If you want to tweak the behaviour of the renderer, this is easy. The ExceptionRenderer is designed to be extended.

## Step 1: Extend

Create `app/Support/Api/ExceptionRenderer.php`:

```php
<?php

declare(strict_types=1);

namespace App\Support\Api;

use Floor9design\LaravelJsonApiExceptions\Support\Api\ExceptionRenderer as BaseExceptionRenderer;

class ExceptionRenderer extends BaseExceptionRenderer
{
}
```

## Step 2: Update `bootstrap/app.php`

In `app.php` update that namespace to include the new class, replacing the default `ExceptionRenderer` import:

```php 
use App\Support\Api\ExceptionRenderer;
```

## Step 3: Create a custom response

You can then update any reponses, or add new ones in your `App\Support\Api\ExceptionRenderer`

### Overriding an existing method/response:

```php
    // overwrite an existing exception: for example - a custom message!
    protected function handleAuthenticationException(AuthenticationException $e): Response
    {
        return $this->jsonApiErrorResponse(
            status: 401,
            code: '401',
            title: 'Unauthenticated',
            detail: 'I\'m sorry Dave. I can\'t let you do that.',
        );
    }
```

### If you need to add a custom exception:

Let's consider a custom exception that was `NotStylishEnoughException`

```php
    // custom exception - an imaginary new 452 exception
    protected function customNotStylishEnoughException(Request $request, Throwable $e)
    {
        return $this->jsonApiErrorResponse(
            status: 452,
            code: '452',
            title: 'Not stylish enough',
            detail: 'Your request did not reach the prerequisite levels of style to be parsed',
        );
    }

```

Within the base `ExceptionRenderer` the following method is called:

```php
    protected function handleCustomExceptions(Request $request, Throwable $e): ?Response
    {
        return null;
    }
```

Thus to add custom exceptions, simply override the method in your class:

```php
    // called every time
    protected function handleCustomExceptions(Request $request, Throwable $e): ?Response
    {
        if($e instanceof NotStylishEnoughException) {
            return $this->customNotStylishEnoughException($request, $e);    
        }
    
        return null;
    }
```