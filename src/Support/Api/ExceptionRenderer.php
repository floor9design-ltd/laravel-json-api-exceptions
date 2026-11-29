<?php
/**
 * ExceptionRenderer.php
 *
 * ExceptionHandler class
 *
 * php 8.2+
 *
 * @category  None
 * @package   Floor9design\LaravelJsonApiExceptions\App\Support\Api
 * @author    Rick Morice <rick@floor9design.com>
 * @copyright Floor9design Ltd
 * @license   MIT
 * @version   1.0.0
 * @link      https://floor9design.com
 * @since     File available since pre-release development cycle
 *
 */

declare(strict_types=1);

namespace Floor9design\LaravelJsonApiExceptions\Support\Api;

use Floor9design\JsonApiFormatter\Exceptions\JsonApiFormatterException;
use Floor9design\JsonApiFormatter\Models\Error;
use Floor9design\JsonApiFormatter\Models\JsonApiFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Class ExceptionHandler
 *
 * Class to handle exceptions in the Laravel framework and return them as formatted JSON:API responses.
 *
 * @category  None
 * @package   Floor9design\LaravelJsonApiExceptions\App\Support\Api
 * @author    Rick Morice <rick@floor9design.com>
 * @copyright Floor9design Ltd
 * @license   MIT
 * @version   1.0.0
 * @link      https://floor9design.com
 * @link      https://laravel.com/
 * @link      https://jsonapi.org/
 * @link      https://jsonapi-validator.herokuapp.com/
 * @since     File available since pre-release development cycle
 * @see       https://jsonapi.org/format/
 */
class ExceptionRenderer
{
    /**
     * @param JsonApiFormatter $json_api_formatter
     */
    public function __construct(
        protected JsonApiFormatter $json_api_formatter,
    ) {}

    /**
     * @param Request $request
     * @param Throwable $e
     * @return Response
     * @throws JsonApiFormatterException
     */
    public function render(Request $request, Throwable $e): Response
    {
        return $this->handleCustomExceptions($request, $e) ?? match (true) {
            $e instanceof ValidationException => $this->handleValidationException($e),
            $e instanceof AuthenticationException => $this->handleAuthenticationException($e),
            $e instanceof AuthorizationException => $this->handleAuthorizationException($e),
            $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => $this->handleNotFoundException($e),
            $e instanceof HttpExceptionInterface => $this->handleHttpException($e),
            default => $this->handleUnexpectedException($e),
        };
    }

    /**
     * @param Request $request
     * @param Throwable $e
     * @return Response|null
     */
    protected function handleCustomExceptions(Request $request, Throwable $e): ?Response
    {
        return null;
    }

    /**
     * @param ValidationException $e
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function handleValidationException(ValidationException $e): Response
    {
        $errors = [];

        /** @var array<array-key, list<string>> $validationErrors */
        $validationErrors = $e->errors();

        foreach ($validationErrors as $messages) {
            foreach ($messages as $message) {
                $errors[] = new Error(
                    id: Uuid::uuid4()->toString(),
                    links: null,
                    status: '422',
                    code: '422',
                    title: 'Validation Error',
                    detail: $message,
                );
            }
        }

        return $this->jsonApiErrorsResponse($errors, 422);
    }

    /**
     * @param AuthenticationException $e
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function handleAuthenticationException(AuthenticationException $e): Response
    {
        return $this->jsonApiErrorResponse(
            status: 401,
            code: '401',
            title: 'Unauthenticated',
            detail: 'Authentication is required.',
        );
    }

    /**
     * @param AuthorizationException $e
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function handleAuthorizationException(AuthorizationException $e): Response
    {
        return $this->jsonApiErrorResponse(
            status: 403,
            code: '403',
            title: 'Forbidden',
            detail: config('app.debug')
                ? $e->getMessage()
                : 'You are not allowed to perform this action.',
        );
    }

    /**
     * @param ModelNotFoundException<*>|NotFoundHttpException $e
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function handleNotFoundException(
        ModelNotFoundException|NotFoundHttpException $e,
    ): Response {
        if (
            $e instanceof ModelNotFoundException ||
            $e->getPrevious() instanceof ModelNotFoundException
        ) {
            return $this->jsonApiErrorResponse(
                status: 404,
                code: 'resource_not_found',
                title: 'Not Found',
                detail: 'Resource not found.',
            );
        }

        return $this->jsonApiErrorResponse(
            status: 404,
            code: 'endpoint_not_found',
            title: 'Not Found',
            detail: 'Endpoint not found.',
        );
    }

    /**
     * @param HttpExceptionInterface $e
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function handleHttpException(HttpExceptionInterface $e): Response
    {
        $status = $e->getStatusCode();

        return $this->jsonApiErrorResponse(
            status: $status,
            code: (string)$status,
            title: Response::$statusTexts[$status] ?? 'HTTP Error',
            detail: config('app.debug')
                ? $e->getMessage()
                : 'Request failed.',
            headers: $e->getHeaders(),
        );
    }

    /**
     * @param Throwable $e
     * @return Response
     */
    protected function handleUnexpectedException(Throwable $e): Response
    {
        return $this->jsonApiErrorResponse(
            status: 500,
            code: '500',
            title: 'Server Error',
            detail: config('app.debug')
                ? $e->getMessage()
                : 'Something went wrong.',
        );
    }

    /**
     * @param int $status
     * @param string $code
     * @param string $title
     * @param string $detail
     * @param array<array-key, mixed> $headers
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function jsonApiErrorResponse(
        int $status,
        string $code,
        string $title,
        string $detail,
        array $headers = [],
    ): Response {
        $error = new Error(
            id: Uuid::uuid4()->toString(),
            links: null,
            status: (string)$status,
            code: $code,
            title: $title,
            detail: $detail,
        );

        return $this->jsonApiErrorsResponse([$error], $status, $headers);
    }

    /**
     * @param list<Error> $errors
     * @param int $status
     * @param array<array-key, mixed> $headers
     * @return Response
     * @throws JsonApiFormatterException
     */
    protected function jsonApiErrorsResponse(
        array $errors,
        int $status,
        array $headers = [],
    ): Response {
        return response(
            $this->json_api_formatter->errorResponse($errors),
            $status,
            $headers,
        )->header(
            'Content-Type',
            $this->json_api_formatter->getContentType(),
        );
    }
}