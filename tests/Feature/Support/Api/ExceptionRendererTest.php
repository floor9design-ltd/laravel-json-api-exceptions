<?php

declare(strict_types=1);

namespace Floor9design\LaravelJsonApiExceptions\Tests\Support\Api;

use Floor9design\JsonApiFormatter\Models\JsonApiFormatter;
use Floor9design\LaravelJsonApiExceptions\Support\Api\ExceptionRenderer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\ResponseFactory as ResponseFactoryContract;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ExceptionRendererTest extends TestCase
{
    private Container $previousContainer;

    private Repository $config;

    private JsonApiFormatter $formatter;

    private ExceptionRenderer $renderer;

    private Request $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->config = new Repository(['app' => ['debug' => false]]);

        $container = new Container();
        $container->instance('config', $this->config);
        $container->instance(
            ResponseFactoryContract::class,
            new ResponseFactory(
                $this->createStub(ViewFactory::class),
                $this->createStub(Redirector::class),
            ),
        );
        Container::setInstance($container);

        $this->formatter = new JsonApiFormatter();
        $this->renderer = new ExceptionRenderer($this->formatter);
        $this->request = Request::create('/api/widgets');
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    #[DataProvider('exceptionResponses')]
    public function testRendersTheExpectedError(
        Throwable $exception,
        int $status,
        string $code,
        string $title,
        string $detail,
    ): void {
        $response = $this->renderer->render($this->request, $exception);
        $document = $this->decodeResponse($response, $status);

        self::assertCount(1, $document['errors']);
        $this->assertError($document['errors'][0], $status, $code, $title, $detail);
    }

    public static function exceptionResponses(): iterable
    {
        yield 'unauthenticated' => [
            new AuthenticationException('Internal authentication detail'),
            401,
            '401',
            'Unauthenticated',
            'Authentication is required.',
        ];

        yield 'forbidden' => [
            new AuthorizationException('Internal policy detail'),
            403,
            '403',
            'Forbidden',
            'You are not allowed to perform this action.',
        ];

        yield 'missing model' => [
            new ModelNotFoundException(),
            404,
            'resource_not_found',
            'Not Found',
            'Resource not found.',
        ];

        yield 'missing model wrapped by Laravel' => [
            new NotFoundHttpException('Internal model detail', new ModelNotFoundException()),
            404,
            'resource_not_found',
            'Not Found',
            'Resource not found.',
        ];

        yield 'unknown endpoint' => [
            new NotFoundHttpException('Internal route detail'),
            404,
            'endpoint_not_found',
            'Not Found',
            'Endpoint not found.',
        ];

        yield 'HTTP exception' => [
            new HttpException(405, 'Internal method detail'),
            405,
            '405',
            'Method Not Allowed',
            'Request failed.',
        ];

        yield 'unexpected exception' => [
            new RuntimeException('Internal server detail'),
            500,
            '500',
            'Server Error',
            'Something went wrong.',
        ];
    }

    public function testReturnsEachValidationMessageWithItsOwnErrorId(): void
    {
        $validator = new Validator(new Translator(new ArrayLoader(), 'en'), [], []);
        $validator->errors()->add('name', 'A name is required.');
        $validator->errors()->add('name', 'The name must be a string.');
        $validator->errors()->add('email', 'An email address is required.');

        $response = $this->renderer->render(
            $this->request,
            new ValidationException($validator),
        );

        $document = $this->decodeResponse($response, 422);
        $errors = $document['errors'];

        self::assertCount(3, $errors);
        $this->assertError($errors[0], 422, '422', 'Validation Error', 'A name is required.');
        $this->assertError($errors[1], 422, '422', 'Validation Error', 'The name must be a string.');
        $this->assertError($errors[2], 422, '422', 'Validation Error', 'An email address is required.');
        self::assertCount(3, array_unique(array_column($errors, 'id')));
    }

    public function testItPreservesHttpExceptionHeaders(): void
    {
        $response = $this->renderer->render(
            $this->request,
            new HttpException(429, 'Rate limit exceeded.', headers: ['Retry-After' => '60']),
        );

        $document = $this->decodeResponse($response, 429);

        self::assertSame('60', $response->headers->get('Retry-After'));
        self::assertCount(1, $document['errors']);
        $this->assertError($document['errors'][0], 429, '429', 'Too Many Requests', 'Request failed.');
    }

    #[DataProvider('debugExceptions')]
    public function testItExposesTheExceptionMessageInDebugMode(
        Throwable $exception,
        int $status,
    ): void {
        $this->config->set('app.debug', true);

        $response = $this->renderer->render($this->request, $exception);
        $document = $this->decodeResponse($response, $status);

        self::assertCount(1, $document['errors']);
        self::assertSame($exception->getMessage(), $document['errors'][0]['detail']);
    }

    public static function debugExceptions(): iterable
    {
        yield 'forbidden' => [new AuthorizationException('Policy denied access.'), 403];
        yield 'HTTP exception' => [new HttpException(400, 'The request could not be read.'), 400];
        yield 'unexpected exception' => [new RuntimeException('Internal server detail'), 500];
    }

    public function testCustomHandlingCanOverrideADefault(): void
    {
        $response = $this->makeCustomRenderer()->render(
            Request::create('/api/widgets'),
            new AuthenticationException(),
        );

        $document = $this->decodeResponse($response, 401);

        self::assertCount(1, $document['errors']);
        $this->assertError(
            $document['errors'][0],
            401,
            'widget_auth_required',
            'Unauthenticated',
            'Sign in to access widgets.',
        );
    }

    public function testCustomHandlingFallsThroughToTheDefault(): void
    {
        $response = $this->makeCustomRenderer()->render(
            Request::create('/api/projects'),
            new AuthenticationException(),
        );

        $document = $this->decodeResponse($response, 401);

        self::assertCount(1, $document['errors']);
        $this->assertError(
            $document['errors'][0],
            401,
            '401',
            'Unauthenticated',
            'Authentication is required.',
        );
    }

    private function makeCustomRenderer(): ExceptionRenderer
    {
        return new class ($this->formatter) extends ExceptionRenderer {
            protected function handleCustomExceptions(Request $request, Throwable $e): ?Response
            {
                if ($request->is('api/widgets') && $e instanceof AuthenticationException) {
                    return $this->jsonApiErrorResponse(
                        status: 401,
                        code: 'widget_auth_required',
                        title: 'Unauthenticated',
                        detail: 'Sign in to access widgets.',
                    );
                }

                return null;
            }
        };
    }

    /**
     * @param Response $response
     * @param int $status
     * @return array{errors: list<array<string, mixed>>}
     * @throws \JsonException
     */
    private function decodeResponse(Response $response, int $status): array
    {
        self::assertSame($status, $response->getStatusCode());
        self::assertSame('application/vnd.api+json', $response->headers->get('Content-Type'));

        $content = $response->getContent();
        self::assertIsString($content);

        $document = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        self::assertArrayHasKey('errors', $document);
        self::assertIsArray($document['errors']);
        self::assertTrue(array_is_list($document['errors']));
        self::assertArrayNotHasKey('data', $document);

        return $document;
    }

    /**
     * @param array<string, mixed> $error
     */
    private function assertError(
        array $error,
        int $status,
        string $code,
        string $title,
        string $detail,
    ): void {
        self::assertSame((string)$status, $error['status']);
        self::assertSame($code, $error['code']);
        self::assertSame($title, $error['title']);
        self::assertSame($detail, $error['detail']);
        self::assertIsString($error['id']);
        self::assertTrue(Uuid::isValid($error['id']));
    }
}