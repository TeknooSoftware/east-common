<?php

/*
 * East Common.
 *
 * LICENSE
 *
 * This source file is subject to the 3-Clause BSD license
 * it is available in LICENSE file at the root of this package
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to richard@teknoo.software so we can send you a copy immediately.
 *
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 *
 * @link        https://teknoo.software/east-collection/common Project website
 *
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */

declare(strict_types=1);

namespace Teknoo\Tests\East\Common\Behat;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DI\Container;
use DI\ContainerBuilder;
use DateTime;
use DateTimeImmutable;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\ClassMetadataFactory;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectRepository;
use Exception;
use Laminas\Diactoros\ResponseFactory;
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\UploadedFileFactory;
use Laminas\Diactoros\Uri;
use Lexik\Bundle\JWTAuthenticationBundle\LexikJWTAuthenticationBundle;
use OTPHP\TOTP;
use PHPUnit\Framework\Assert;
use ParagonIE\ConstantTime\Base32;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use ReflectionClass;
use ReflectionObject;
use Scheb\TwoFactorBundle\SchebTwoFactorBundle;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder as SfContainerBuilder;
use Symfony\Component\HttpFoundation\Request as SfRequest;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Mailer\Event\MessageEvents;
use Symfony\Component\Mailer\Test\Constraint\EmailCount;
use Symfony\Component\PasswordHasher\Hasher\SodiumPasswordHasher;
use Symfony\Component\Routing\Router;
use Teknoo\DI\SymfonyBridge\DIBridgeBundle;
use Teknoo\East\CommonBundle\Object\PasswordAuthenticatedUser;
use Teknoo\East\CommonBundle\Object\UserWithRecoveryAccess;
use Teknoo\East\CommonBundle\TeknooEastCommonBundle;
use Teknoo\East\Common\Contracts\Object\IdentifiedObjectInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\GetStreamFromMediaInterface;
use Teknoo\East\Common\Loader\MediaLoader;
use Teknoo\East\Common\Object\Media as BaseMedia;
use Teknoo\East\Common\Object\Media;
use Teknoo\East\Common\Object\StoredPassword;
use Teknoo\East\Common\Object\TOTPAuth;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\Recipe\Plan\RenderMediaEndPoint;
use Teknoo\East\Foundation\Time\DatesService;
use Teknoo\East\FoundationBundle\EastFoundationBundle;
use Teknoo\East\Foundation\Client\ClientInterface;
use Teknoo\East\Foundation\Client\ResponseInterface as EastResponse;
use Teknoo\East\Foundation\EndPoint\RecipeEndPoint;
use Teknoo\East\Foundation\Manager\Manager;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\East\Foundation\Middleware\MiddlewareInterface;
use Teknoo\East\Foundation\Recipe\PlanInterface;
use Teknoo\East\Foundation\Router\Result;
use Teknoo\East\Foundation\Router\ResultInterface as RouterResultInterface;
use Teknoo\East\Foundation\Router\RouterInterface;
use Teknoo\East\Foundation\Template\EngineInterface;
use Teknoo\East\Foundation\Template\ResultInterface;
use Teknoo\East\Twig\Template\Engine;
use Teknoo\Recipe\Promise\PromiseInterface;
use Teknoo\Tests\East\Common\Behat\Extension\LoaderForTest;
use Teknoo\Tests\East\Common\Behat\Extension\ManagerForTest;
use Teknoo\Tests\East\Common\Behat\Object\MyImmutableObject;
use Teknoo\Tests\East\Common\Behat\Object\MyObject;
use Teknoo\Tests\East\Common\Behat\Object\MyObjectTimeStampable;
use Teknoo\Tests\East\Common\Behat\Object\MyVisitableObject;
use Throwable;
use Twig\Environment;

use function array_key_exists;
use function bin2hex;
use function copy;
use function date_default_timezone_set;
use function error_reporting;
use function file_exists;
use function file_get_contents;
use function fopen;
use function function_exists;
use function in_array;
use function ini_set;
use function is_numeric;
use function json_decode;
use function json_encode;
use function opcache_invalidate;
use function parse_str;
use function random_bytes;
use function random_int;
use function realpath;
use function str_replace;
use function str_starts_with;
use function strlen;
use function unlink;

/**
 * Defines application features from the specific context.
 */
class FeatureContext implements Context
{
    use ApiTrait;
    use ApiKeysTrait;
    use BearerTokensTrait;
    use PasskeysTrait;

    public ?Container $container = null;

    private ?BaseKernel $symfonyKernel = null;

    /*
     * In API mode, the Symfony kernel uses the real Twig engine (with templates shipped by the bundle) and the real
     * Symfony Serializer, instead of the twig mock
     */
    private bool $apiMode = false;

    private ?RouterInterface $router = null;

    private ?ClientInterface $client = null;

    public ?ObjectRepository $objectRepository = null;

    private ?RecipeEndPoint $staticEndPoint = null;

    private ?RecipeEndPoint $mediaEndPoint = null;

    public ?EngineInterface $templating = null;

    public ?Environment $twig = null;

    public ?Response $sfResponse = null;

    public ?ResponseInterface $response = null;

    public ?Throwable $error = null;

    public $createdObjects = [];

    public $updatedObjects = [];

    private ?User $user = null;

    private array $cookies = [];

    private ?MediaLoader $mediaLoader = null;

    public bool $noOverride = true;

    public function __construct()
    {
        date_default_timezone_set('UTC');

        error_reporting(E_ALL);

        //Each scenario compiles its own container (containers of the API mode, with Twig and the Serializer, are
        //heavier), the memory is not released between scenarios
        ini_set('memory_limit', '1G');
    }

    #[Given('I have DI initialized')]
    public function iHaveDiInitialized(): void
    {
        $containerDefinition = new ContainerBuilder();
        $rootDir = dirname(__DIR__, 2);
        $containerDefinition->addDefinitions(
            include $rootDir.'/vendor/teknoo/east-foundation/src/di.php'
        );
        $containerDefinition->addDefinitions(
            include $rootDir . '/src/di.php'
        );
        $containerDefinition->addDefinitions(
            include $rootDir.'/infrastructures/doctrine/di.php'
        );
        $containerDefinition->addDefinitions(
            include $rootDir.'/infrastructures/di.php'
        );

        $this->container = $containerDefinition->build();

        $this->container->set(ObjectManager::class, $this->buildObjectManager());
    }

    #[BeforeScenario]
    public function clean(): void
    {
        $this->user = null;
        $this->authenticator = null;
        $this->passkeyOptions = null;
        $this->passkeyCredential = null;
        $this->cookies = [];
        $this->apiHeaders = [];
        $this->remembered = [];
        $this->noOverride = true;

        if (file_exists(__DIR__ . '/../var/cache/url_matching_routes.php')) {
            unlink(__DIR__ . '/../var/cache/url_matching_routes.php');
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate(__DIR__ . '/../var/cache/url_matching_routes.php');
        }

        $routerRc = new ReflectionClass(Router::class);
        $routerRc->setStaticPropertyValue('cache', []);

        $this->getExtensionManagerForTest()->disabling();
    }

    private function getExtensionManagerForTest(): ManagerForTest
    {
        return ManagerForTest::run(new LoaderForTest());
    }

    #[Given('I have DI With Symfony initialized')]
    public function iHaveDiWithSymfonyInitialized(): void
    {
        $this->symfonyKernel = $this->buildSymfonyKernel(false);
    }

    #[Given('I have DI With Symfony initialized for API')]
    public function iHaveDiWithSymfonyInitializedForApi(): void
    {
        $this->symfonyKernel = $this->buildSymfonyKernel(true);
    }

    private function buildSymfonyKernel(bool $apiMode): BaseKernel
    {
        $this->apiMode = $apiMode;

        return new class ($this, 'test', $apiMode) extends BaseKernel {
            use MicroKernelTrait;

            private FeatureContext $context;

            private bool $apiMode;

            public function __construct(FeatureContext $context, string $environment, bool $apiMode)
            {
                $this->context = $context;
                $this->apiMode = $apiMode;

                parent::__construct($environment, false);
            }

            public function getProjectDir(): string
            {
                return dirname(__DIR__, 2);
            }

            public function getCacheDir(): string
            {
                return dirname(__DIR__).'/var/cache';
            }

            public function getLogDir(): string
            {
                return dirname(__DIR__).'/var/logs';
            }

            public function registerBundles(): iterable
            {
                yield new DIBridgeBundle();
                yield new EastFoundationBundle();
                yield new TeknooEastCommonBundle();
                yield new FrameworkBundle();
                yield new SecurityBundle();
                yield new SchebTwoFactorBundle();
                yield new LexikJWTAuthenticationBundle();

                if ($this->apiMode) {
                    yield new TwigBundle();
                }
            }

            protected function configureContainer(SfContainerBuilder $container, LoaderInterface $loader)
            {
                $loader->load(__DIR__.'/config/packages/*.yaml', 'glob');
                $loader->load(__DIR__.'/config/services.yaml');

                if ($this->apiMode) {
                    $loader->load(__DIR__.'/config/api/*.yaml', 'glob');
                } else {
                    $loader->load(__DIR__.'/config/html/*.yaml', 'glob');
                }

                $container->setParameter('container.autowiring.strict_mode', true);
                $container->setParameter('container.dumper.inline_class_loader', true);
                $container->setParameter(
                    'teknoo.east.common.assets.no_overwrite',
                    $this->context->noOverride,
                );
            }

            protected function configureRoutes($routes): void
            {
                $thisDir = __DIR__;
                $rootDir = dirname(__DIR__, 2);
                $routes->import($rootDir . '/infrastructures/symfony/config/admin_*.yaml', 'glob')
                    ->prefix('/admin');
                $routes->import($thisDir . '/config/routes/*.yaml', 'glob');
                $routes->import($rootDir . '/infrastructures/symfony/config/r*.yaml', 'glob');
            }

            protected function getContainerClass(): string
            {
                $characters = 'abcdefghijklmnopqrstuvwxyz';
                $str = '';
                for ($i = 0; $i < 10; ++$i) {
                    $str .= $characters[random_int(0, strlen($characters) - 1)];
                }

                return $str;
            }
        };
    }

    #[Given('with css non minified files')]
    public function withCssNonMinifiedFiles(): void
    {
        $file = realpath(__DIR__ . '/../support/build/css/main.min.css');
        if (false !== $file && file_exists($file)) {
            unlink($file);
        }

        $file = realpath(__DIR__ . '/../support/build/css/main.2.0.0.min.css');
        if (false !== $file && file_exists($file)) {
            unlink($file);
        }
    }

    #[Given('with css files already minified file into an unique file')]
    public function withCssFilesAlreadyMinifiedFileIntoAnUniqueFile(): void
    {
        $filePrev = realpath(__DIR__ . '/../support/build/css/prev.min.css');
        $fileMain = realpath(__DIR__ . '/../support/build/css/main.min.css');
        if (false !== $fileMain && file_exists($fileMain)) {
            unlink($fileMain);
        }

        copy($filePrev, __DIR__ . '/../support/build/css/main.min.css');

        $fileMain = realpath(__DIR__ . '/../support/build/css/main.2.0.0.min.css');
        if (false !== $fileMain && file_exists($fileMain)) {
            unlink($fileMain);
        }
    }

    #[Given('with js non minified files')]
    public function withJsNonMinifiedFiles(): void
    {
        $file = realpath(__DIR__ . '/../support/build/js/main.min.js');
        if (false !== $file && file_exists($file)) {
            unlink($file);
        }

        $file = realpath(__DIR__ . '/../support/build/js/main.2.0.0.min.js');
        if (false !== $file && file_exists($file)) {
            unlink($file);
        }
    }

    #[Given('with js files already minified file into an unique file')]
    public function withJsFilesAlreadyMinifiedFileIntoAnUniqueFile(): void
    {
        $filePrev = __DIR__ . '/../support/build/js/prev.min.js';
        $fileMain = __DIR__ . '/../support/build/js/main.min.js';
        if (file_exists($fileMain)) {
            unlink($fileMain);
        }

        copy($filePrev, $fileMain);

        $fileMain = __DIR__ . '/../support/build/js/main.2.0.0.min.js';
        if (file_exists($fileMain)) {
            unlink($fileMain);
        }
    }

    #[Given('overriding of minified assets is enabled')]
    public function overridingOfMinifiedAssetsIsEnabled(): void
    {
        $this->noOverride = false;
    }

    public function buildObjectManager(): ObjectManager
    {
        return new readonly class ($this) implements ObjectManager {
            private \Teknoo\Tests\East\Common\Behat\FeatureContext $featureContext;

            /**
             *  constructor.
             */
            public function __construct(FeatureContext $featureContext)
            {
                $this->featureContext = $featureContext;
            }

            public function find($className, $id): ?object
            {
            }

            /**
             * @param IdentifiedObjectInterface $object
             */
            public function persist($object): void
            {
                if ($id = $object->getId()) {
                    $this->featureContext->updatedObjects[$id] = $object;
                } else {
                    $object->id = 'eastcommon' . bin2hex(random_bytes(23));
                    $this->featureContext->createdObjects[] = $object;

                    $this->featureContext->getObjectRepository()->setObject(['id' => $object->getId()], $object);
                }
            }

            public function remove($object): void
            {
            }

            public function clear($objectName = null): void
            {
            }

            public function detach($object): void
            {
            }

            public function refresh($object): void
            {
            }

            public function flush(): void
            {
            }

            public function getRepository($className): ObjectRepository
            {
                return $this->featureContext->getObjectRepository();
            }

            public function getClassMetadata($className): ClassMetadata
            {
            }

            public function getMetadataFactory(): ClassMetadataFactory
            {
            }

            public function initializeObject($obj): void
            {
            }

            public function contains($object): bool
            {
            }

            public function isUninitializedObject(mixed $value): bool
            {
                return false;
            }
        };
    }

    public function getObjectRepository(): ObjectRepository
    {
        if (null !== $this->objectRepository) {
            return $this->objectRepository;
        }

        $this->objectRepository = new class () implements ObjectRepository {
            private ?object $object = null;

            private array $criteria;

            private array $allObjects = [];

            private ?Throwable $failure = null;

            /**
             * Other criteria to find an object, kept with the criteria of `setObject()`
             * @var array<int, array{0: array<string, mixed>, 1: object}>
             */
            private array $otherObjects = [];

            public function addObject(array $criteria, object $object): self
            {
                $this->otherObjects[] = [$criteria, $object];

                return $this;
            }

            public function failWith(?Throwable $failure): self
            {
                $this->failure = $failure;

                return $this;
            }

            /**
             * @param object $object
             * @return $this
             */
            public function setObject(array $criteria, ?object $object): self
            {
                $this->criteria = $criteria;
                $this->object = $object;

                if (null !== $object && !in_array($object, $this->allObjects, true)) {
                    $this->allObjects[] = $object;
                }

                return $this;
            }

            public function find($id): ?object
            {
            }

            public function findAll(): array
            {
            }

            public function findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null): array
            {
                return $this->allObjects;
            }

            public function findOneBy(array $criteria): ?object
            {
                if (null !== $this->failure) {
                    throw $this->failure;
                }

                if (array_key_exists('deletedAt', $criteria)) {
                    unset($criteria['deletedAt']);
                }

                if (isset($criteria['or'][0]['active'])) {
                    unset($criteria['or']);
                }

                if (isset($criteria['slug']) && 'page-with-error' === $criteria['slug']) {
                    throw new Exception('Error', 404);
                }

                if ($this->criteria == $criteria) {
                    return $this->object;
                }

                foreach ($this->otherObjects as [$otherCriteria, $otherObject]) {
                    if ($otherCriteria == $criteria) {
                        return $otherObject;
                    }
                }

                return null;
            }

            public function getClassName(): string
            {
                return $this->className;
            }

            public function getObject(): ?object
            {
                return $this->object;
            }
        };

        return $this->objectRepository;
    }

    #[Given('a templating engine')]
    public function aTemplatingEngine(): void
    {
        $this->templating = new readonly class ($this) implements EngineInterface {
            private \Teknoo\Tests\East\Common\Behat\FeatureContext $context;

            public function __construct(FeatureContext $context)
            {
                $this->context = $context;
            }

            public function render(PromiseInterface $promise, $name, array $parameters = []): EngineInterface
            {
                if ('404-error' === $name) {
                    $promise->fail(new Exception('Error 404'));

                    return $this;
                }

                Assert::assertEquals($this->context->templateToCall, $name);

                $keys = [];
                $values = [];

                $result = $this->context->buildResultObject(str_replace($keys, $values, $this->context->templateContent));
                $promise->success($result);

                return $this;
            }

            public function exists($name): void
            {
            }

            public function supports($name): void
            {
            }
        };

        $this->container->set(EngineInterface::class, $this->templating);
    }

    #[Given('a Media Loader')]
    public function aMediaLoader(): void
    {
        $this->mediaLoader = $this->container->get(MediaLoader::class);
    }

    #[Given('an available image called :name')]
    public function anAvailableImageCalled(string $name): void
    {
        $media = new class () extends Media {
            /**
             * @inheritDoc
             */
            public function getResource()
            {
                $hf = fopen('php://memory', 'rw');
                fwrite($hf, 'fooBar');
                fseek($hf, 0);

                return $hf;
            }
        };

        $this->getObjectRepository()->setObject(
            [
                'or' => [
                    ['id' => $name],
                    ['metadata.legacyId' => $name,]
                ]
            ],
            $media->setId($name)
                ->setName($name)
        );
    }

    #[Given('a Endpoint able to serve resource from database.')]
    public function aEndpointAbleToServeResourceFromDatabase(): void
    {
        $this->container->set(
            GetStreamFromMediaInterface::class,
            new class ($this->container->get(StreamFactoryInterface::class)) implements GetStreamFromMediaInterface {
                protected StreamFactoryInterface $streamFactory;

                public function __construct(StreamFactoryInterface $streamFactory)
                {
                    $this->streamFactory = $streamFactory;
                }

                public function __invoke(
                    BaseMedia $media,
                    ManagerInterface $manager
                ): GetStreamFromMediaInterface {
                    $hf = fopen('php://memory', 'rw+');
                    fwrite($hf, 'fooBar');
                    fseek($hf, 0);

                    $stream = $this->streamFactory->createStreamFromResource($hf);

                    $manager->updateWorkPlan([
                        StreamInterface::class => $stream,
                    ]);

                    return $this;
                }
            }
        );

        $this->mediaEndPoint = new RecipeEndPoint(
            $this->container->get(RenderMediaEndPoint::class),
            $this->container
        );
    }

    #[Given('I register a router')]
    public function iRegisterARouter(): void
    {
        $this->router = new class () implements RouterInterface {
            private array $routes = [];

            private array $params = [];

            public function registerRoute(string $route, callable $controller, array $params = []): self
            {
                $this->routes[$route] = $controller;
                $this->params[$route] = $params;

                return $this;
            }

            /**
             * @inheritDoc
             */
            public function execute(
                ClientInterface $client,
                MessageInterface $request,
                ManagerInterface $manager
            ): MiddlewareInterface {
                if (!$request instanceof ServerRequestInterface) {
                    return $this;
                }

                $path = $request->getUri()->getPath();

                foreach ($this->routes as $route => $endpoint) {
                    $values = [];
                    if (preg_match($route, $path, $values)) {
                        $result = new Result($endpoint);
                        $request = $request->withAttribute(RouterInterface::ROUTER_RESULT_KEY, $result);

                        foreach ($values as $key => $value) {
                            if (!is_numeric($key)) {
                                $request = $request->withAttribute($key, $value);
                            }
                        }

                        foreach ($this->params[$route] as $key => $value) {
                            $request = $request->withAttribute($key, $value);
                        }

                        $manager->updateWorkPlan([RouterResultInterface::class => $result]);

                        $manager->continueExecution($client, $request);

                        break;
                    }
                }

                return $this;
            }
        };

        $this->container->set(RouterInterface::class, $this->router);
    }

    #[Given('The router can process the request :url to controller :controllerName')]
    public function theRouterCanProcessTheRequestToController(string $url, string $controllerName): void
    {
        $controller = null;
        $params = [];
        switch ($controllerName) {
            case 'staticEndPoint':
                $params = ['template' => 'Acme:MyBundle:template.html.twig'];
                $controller = $this->staticEndPoint;
                break;
            case 'mediaEndPoint':
                $controller = $this->mediaEndPoint;
                break;
        }

        if (null !== $controller) {
            $this->router->registerRoute($url, $controller, $params);
        }
    }

    private function buildClient(): ClientInterface
    {
        $this->client = new readonly class ($this) implements ClientInterface {
            private FeatureContext $context;

            /**
             *  constructor.
             */
            public function __construct(FeatureContext $context)
            {
                $this->context = $context;
            }

            /**
             * @inheritDoc
             */
            public function updateResponse(callable $modifier): ClientInterface
            {
                $modifier($this, $this->context->response);

                return $this;
            }

            /**
             * @inheritDoc
             */
            public function acceptResponse(EastResponse | MessageInterface $response): ClientInterface
            {
                $this->context->response = $response;

                return $this;
            }

            /**
             * @inheritDoc
             */
            public function sendResponse(EastResponse | MessageInterface | null $response = null, bool $silently = false): ClientInterface
            {
                if (!empty($response)) {
                    $this->context->response = $response;
                }

                return $this;
            }

            /**
             * @inheritDoc
             */
            public function errorInRequest(Throwable $throwable, bool $silently = false): ClientInterface
            {
                $this->context->error = $throwable;

                return $this;
            }

            public function mustSendAResponse(): ClientInterface
            {
                return $this;
            }

            public function sendAResponseIsOptional(): ClientInterface
            {
                return $this;
            }
        };

        return $this->client;
    }

    private function buildManager(ServerRequest $request): Manager
    {
        $manager = new Manager($this->container->get(PlanInterface::class));

        $this->response = null;
        $this->error = null;

        $this->buildClient();

        $manager->receiveRequest(
            $this->client,
            $request
        );

        return $manager;
    }

    #[When('The server will receive the request :url')]
    public function theServerWillReceiveTheRequest(string $url): void
    {
        $request = new ServerRequest();
        $request = $request->withAttribute('errorTemplate', '<error>-error');
        $request = $request->withMethod('GET');
        $request = $request->withUri(new Uri($url));
        $query = [];
        parse_str($request->getUri()->getQuery(), $query);
        $request = $request->withQueryParams($query);

        $this->buildManager($request);
    }

    #[Then('The client must accept a response')]
    public function theClientMustAcceptAResponse(): void
    {
        Assert::assertInstanceOf(ResponseInterface::class, $this->response);
        Assert::assertNull($this->error);

        if (null !== $this->sfResponse) {
            foreach ($this->sfResponse->headers->getCookies() as $cookie) {
                $this->cookies[$cookie->getName()] = $cookie->getValue();
            }
        }
    }

    #[Then('the response must be a css file')]
    public function theResponseMustBeACssFile(): void
    {
        Assert::assertEquals(
            'text/css; charset=utf-8',
            $this->response->getHeader('Content-Type')[0]
        );
    }

    #[Then('the response must be a js file')]
    public function theResponseMustBeAJsFile(): void
    {
        Assert::assertEquals(
            'text/javascript; charset=utf-8',
            $this->response->getHeader('Content-Type')[0]
        );
    }

    #[Then('the content must be the new minified css')]
    #[Then('the content must be the new :extended minified css')]
    public function theContentMustBeTheNewMinifiedCss(string $extended = ''): void
    {
        if (!empty($extended)) {
            $extended .= '.';
        }

        $fileExpected = realpath(__DIR__ . '/../support/build/css/' . $extended . 'expected.min.css');
        $fileMain = realpath(__DIR__ . '/../support/build/css/main.min.css');
        if (false === $fileMain) {
            $fileMain = realpath(__DIR__ . '/../support/build/css/main.2.0.0.min.css');
        }

        Assert::assertEquals(
            $expected = file_get_contents($fileExpected),
            file_get_contents($fileMain),
        );

        Assert::assertEquals(
            $expected,
            (string) $this->response->getBody(),
        );
    }

    #[Then('the content must be the old minified css')]
    public function theContentMustBeTheOldMinifiedCss(): void
    {
        $filePrev = realpath(__DIR__ . '/../support/build/css/main.1.0.0.min.css.exp');

        Assert::assertEquals(
            file_get_contents($filePrev),
            (string) $this->response->getBody(),
        );
    }

    #[Then('the content must be the existing minified css')]
    public function theContentMustBeTheExistingMinifiedCss(): void
    {
        $filePrev = realpath(__DIR__ . '/../support/build/css/prev.min.css');
        $fileMain = realpath(__DIR__ . '/../support/build/css/main.min.css');

        Assert::assertEquals(
            $expected = file_get_contents($filePrev),
            file_get_contents($fileMain),
        );

        Assert::assertEquals(
            $expected,
            (string) $this->response->getBody(),
        );
    }

    #[Then('the content must be the new minified js')]
    #[Then('the content must be the new :extended minified js')]
    public function theContentMustBeTheNewMinifiedJs(string $extended = ''): void
    {
        if (!empty($extended)) {
            $extended .= '.';
        }

        $fileExpected = realpath(__DIR__ . '/../support/build/js/' . $extended . 'expected.min.js');
        $fileMain = realpath(__DIR__ . '/../support/build/js/main.min.js');
        if (false === $fileMain) {
            $fileMain = realpath(__DIR__ . '/../support/build/js/main.2.0.0.min.js');
        }

        Assert::assertEquals(
            $expected = file_get_contents($fileExpected),
            file_get_contents($fileMain),
        );

        Assert::assertEquals(
            $expected,
            (string) $this->response->getBody(),
        );
    }

    #[Then('the content must be the old minified js')]
    public function theContentMustBeTheOldMinifiedJs(): void
    {
        $filePrev = realpath(__DIR__ . '/../support/build/js/main.1.0.0.min.js.exp');

        Assert::assertEquals(
            file_get_contents($filePrev),
            (string) $this->response->getBody(),
        );
    }

    #[Then('the content must be the existing minified js')]
    public function theContentMustBeTheExistingMinifiedJs(): void
    {
        $filePrev = realpath(__DIR__ . '/../support/build/js/prev.min.js');
        $fileMain = realpath(__DIR__ . '/../support/build/js/main.min.js');

        Assert::assertEquals(
            $expected = file_get_contents($filePrev),
            file_get_contents($fileMain),
        );

        Assert::assertEquals(
            $expected,
            (string) $this->response->getBody(),
        );
    }

    #[Then('I should get :body')]
    public function iShouldGet(string $body): void
    {
        Assert::assertEquals($body, (string) $this->response->getBody());
    }

    #[Then('the response body contains:')]
    public function theResponseBodyContains(PyStringNode $text): void
    {
        Assert::assertStringContainsString($text->getRaw(), (string) $this->response->getBody());
    }

    #[Then('The client must accept an error')]
    public function theClientMustAcceptAnError(): void
    {
        Assert::assertNull($this->response);
        Assert::assertInstanceOf(Throwable::class, $this->error);
    }

    public function buildResultObject(string $body): ResultInterface
    {
        return $result = new readonly class ($body) implements ResultInterface {
            private string $content;

            public function __construct(string $content)
            {
                $this->content = $content;
            }

            public function __toString(): string
            {
                return $this->content;
            }
        };
    }

    #[Given('a twig templating engine')]
    public function aTwigTemplatingEngine(): void
    {
        $this->twig = new class () extends Environment {
            public function __construct()
            {
            }

            public function render($name, array $parameters = []): string
            {
                $apiTemplate = [
                    '@TeknooEastCommon/Api/delete.json.twig',

                ];

                if (in_array($name, $apiTemplate)) {
                    return json_encode(['success' => true]);
                }

                if (isset($parameters['passkeyOptions']) && is_string($parameters['passkeyOptions'])) {
                    return $parameters['passkeyOptions'];
                }

                if (isset($parameters['totpAuth']) && ($totpAuth = $parameters['totpAuth']) instanceof TOTPAuth) {
                    return json_encode(
                        [
                            'topSecret' => $totpAuth->getTopSecret(),
                            'provider' => $totpAuth->getProvider(),
                            'enabled' => $totpAuth->isEnabled(),
                        ]
                    );
                }

                if (empty($parameters['objectInstance'])) {
                    return 'non-object-view';
                }

                //To avoid to manage templating view for crud
                $final = [];
                $ro = new ReflectionObject($object = $parameters['objectInstance']);
                foreach ($ro->getProperties() as $rp) {
                    if (in_array($rp->getName(), [
                        'id',
                        'createdAt',
                        'updatedAt',
                        'deletedAt',
                        'states',
                        'activesStates',
                        'classesByStates',
                        'statesAliasesList',
                        'callerStatedClassesStack',
                        'localeField',
                        'publishedAt',
                        'defaultCallerStatedClassName',
                        'groupsConfigurations',
                        'exportConfigurations',
                        'exportMappings',
                    ])) {
                        continue;
                    }

                    $final[$rp->getName()] = $rp->getValue($object);
                }

                return json_encode($final);
            }
        };
    }

    #[Given('with an extension in our application')]
    public function withAnExtensionInOurApplication(): void
    {
        $this->getExtensionManagerForTest()->enabling();
    }

    #[Then('An object must be persisted')]
    public function anObjectMustBePersisted(): void
    {
        Assert::assertNotEmpty($this->createdObjects);
    }

    private function runSymfony(SFRequest $serverRequest): void
    {
        $this->symfonyKernel->boot();

        $container = $this->symfonyKernel->getContainer();

        $container->set(ObjectManager::class, $this->buildObjectManager());

        if (!$this->apiMode) {
            $container->set('twig', $this->twig);
            $container->set(
                EngineInterface::class,
                new Engine($this->twig)
            );
        }

        $this->sfResponse = $this->symfonyKernel->handle($serverRequest);

        $psrFactory = new PsrHttpFactory(
            new ServerRequestFactory(),
            new StreamFactory(),
            new UploadedFileFactory(),
            new ResponseFactory()
        );

        $this->response = $psrFactory->createResponse($this->sfResponse);

        $this->symfonyKernel->terminate($serverRequest, $this->sfResponse);
    }

    #[When('the client follows the redirection')]
    public function theClientfollowsTheRedirection(): void
    {
        $url = current($this->response->getHeader('location'));
        if (!str_starts_with($url, 'https://')) {
            $url = 'https://foo.com' . $url;
        }

        $serverRequest = SfRequest::create(
            uri: $url,
            method: 'GET',
            cookies: $this->cookies,
        );

        $this->runSymfony($serverRequest);
    }

    #[Then('the last object updated must be deleted')]
    public function theLastObjectUpdatedMustBeDeleted(): void
    {
        Assert::assertNotEmpty(current($this->updatedObjects)->getDeletedAt());
    }

    #[Then('An object :id must be updated')]
    public function anObjectMustBeUpdated(string $id): void
    {
        Assert::assertNotEmpty($this->updatedObjects[$id]);
    }

    private function getLocation(): string
    {
        return str_replace(
            'https://foo.com',
            '',
            current($this->response->getHeader('location')),
        );
    }

    #[Then('It is redirect to :url')]
    public function itIsRedirectTo($url): void
    {
        Assert::assertInstanceOf(ResponseInterface::class, $this->response);
        Assert::assertEquals(302, $this->response->getStatusCode());
        $location = $this->getLocation();

        Assert::assertGreaterThan(0, preg_match("#$url#i", $location));
    }

    #[Then('I should get in the form :body')]
    #[Then('I should get in the response :body')]
    public function iShouldGetInThe(string $body): void
    {
        $expectedBody = json_decode($body, true);

        $actualBody = json_decode((string) $this->response->getBody(), true);

        Assert::assertEquals($expectedBody, $actualBody);
    }

    #[When('Symfony will receive the POST request :url with :body')]
    public function symfonyWillReceiveThePostRequestWith(string $url, $body): void
    {
        $expectedBody = [];
        parse_str((string) $body, $expectedBody);
        $serverRequest = SfRequest::create(
            uri: $url,
            method: 'POST',
            parameters: $expectedBody,
            cookies: $this->cookies,
        );

        $this->runSymfony($serverRequest);
    }

    #[When('Symfony will receive the GET request :url')]
    public function symfonyWillReceiveTheGetRequest(string $url): void
    {
        $serverRequest = SfRequest::create(
            uri: $url,
            method: 'GET',
            cookies: $this->cookies,
        );

        $this->runSymfony($serverRequest);
    }

    //Like a page rendering `csrf_token()`, the token is generated in the session of the client
    private function getCsrfTokenOfTheSession(string $tokenId): string
    {
        $container = $this->symfonyKernel->getContainer()->get('test.service_container');
        $request = SfRequest::create(uri: 'https://foo.com/', cookies: $this->cookies);
        $requestStack = $container->get('request_stack');
        $requestStack->push($request);

        try {
            $session = $container->get('session.factory')->createSession();
            $sessionId = $request->cookies->get($session->getName());
            Assert::assertIsString($sessionId, 'No session is opened to get a CSRF token');
            $session->setId($sessionId);
            $request->setSession($session);

            $token = $container->get('security.csrf.token_manager')->getToken($tokenId)->getValue();
            $session->save();
        } finally {
            $requestStack->pop();
        }

        return $token;
    }

    #[When('Symfony will receive the GET request :url with the CSRF token :tokenId')]
    public function symfonyWillReceiveTheGetRequestWithTheCsrfToken(string $url, string $tokenId): void
    {
        $this->symfonyWillReceiveTheGetRequest(
            $url . '?' . http_build_query(['_token' => $this->getCsrfTokenOfTheSession($tokenId)]),
        );
    }


    #[When('Symfony will receive the JSON request :url with :body')]
    public function symfonyWillReceiveTheJsonRequestWith(string $url, string $body): void
    {
        $serverRequest = SfRequest::create(
            uri: $url,
            method: 'POST',
            server: [
                'CONTENT_TYPE' => 'application/json'
            ],
            content: $body,
        );

        $this->runSymfony($serverRequest);
    }

    #[When('Symfony will receive a wrong 2FA Code')]
    public function symfonyWillReceiveAWrongFaCode(): void
    {
        $serverRequest = SfRequest::create(
            uri: 'https://foo.com/user/2fa/check',
            method: 'POST',
            cookies: $this->cookies,
            parameters: [
                '_auth_code' => '000000',
            ],
        );

        $this->runSymfony($serverRequest);
    }

    #[When('Symfony will receive a valid 2FA Code')]
    public function symfonyWillReceiveAValidFaCode(): void
    {
        $serverRequest = SfRequest::create(
            uri: 'https://foo.com/user/2fa/check',
            method: 'POST',
            cookies: $this->cookies,
            parameters: [
                '_auth_code' => TOTP::createFromSecret(
                    secret: (string) $this->user?->getOneAuthData(TOTPAuth::class)->getTopSecret()
                )->now(),
            ],
        );

        $this->runSymfony($serverRequest);
    }

    #[When('Symfony will receive the DELETE request :url')]
    public function symfonyWillReceiveTheDeleteRequest(string $url): void
    {
        $serverRequest = SfRequest::create($url, 'DELETE', []);

        $this->runSymfony($serverRequest);
    }

    #[Given('a object with id :id')]
    public function aObjectOfTypeWithId($id): void
    {
        $object = new MyObject($id);

        $this->getObjectRepository()->setObject(['id' => $id], $object);
    }

    #[Given('a object with id :id and :properties')]
    public function aObjectOfTypeWithIdAnd($id, $properties): void
    {
        $object = new MyObject($id, $properties['name'] ?? '', $properties['slug'] ?? '');

        $this->getObjectRepository()->setObject(['id' => $id], $object);
    }

    #[Given('a timestampable object with id :id and :properties')]
    public function aTimestampableObjectOfTypeWithIdAnd($id, $properties): void
    {
        $object = new MyObjectTimeStampable(
            id: $id,
            name: $properties['name'] ?? '',
            slug: $properties['slug'] ?? '',
            saved: $properties['saved'] ?? '',
        );

        $this->getObjectRepository()->setObject(['id' => $id], $object);
    }

    #[Given('a visitable object with id :id and :properties')]
    public function aVisitableObjectOfTypeWithIdAnd($id, $properties): void
    {
        $object = new MyVisitableObject(
            id: $id,
            name: $properties['name'] ?? '',
            slug: $properties['slug'] ?? '',
            saved: $properties['saved'] ?? '',
        );

        $this->getObjectRepository()->setObject(['id' => $id], $object);
    }

    #[Given('an immutable object with id :id and :properties')]
    public function anImmutableObjectOfTypeWithIdAnd($id, $properties): void
    {
        $object = new MyImmutableObject(
            id: $id,
            name: $properties['name'] ?? '',
            slug: $properties['slug'] ?? '',
        );

        $this->getObjectRepository()->setObject(['id' => $id], $object);
    }

    #[Then('no session must be opened')]
    public function noSessionMustBeOpened(): void
    {
        $container = $this->symfonyKernel->getContainer()->get(GetTokenStorageService::class);
        if (!$container->tokenStorage) {
            Assert::fail('The SecurityBundle is not registered in your application.');
        }

        if (null === $token = $container->tokenStorage->getToken()) {
            return;
        }

        Assert::assertEmpty($token->getUser());
    }

    #[Then('a session must be opened')]
    public function aSessionMustBeOpened(): void
    {
        $container = $this->symfonyKernel->getContainer()->get(GetTokenStorageService::class);
        if (!$container->tokenStorage) {
            Assert::fail('The SecurityBundle is not registered in your application.');
        }

        Assert::assertNotEmpty($token = $container->tokenStorage->getToken());
        Assert::assertInstanceOf(PasswordAuthenticatedUser::class, $token->getUser());
    }

    #[Then('a recovery session must be opened')]
    public function aRecoverySessionMustBeOpened(): void
    {
        $container = $this->symfonyKernel->getContainer()->get(GetTokenStorageService::class);
        if (!$container->tokenStorage) {
            Assert::fail('The SecurityBundle is not registered in your application.');
        }

        Assert::assertNotEmpty($token = $container->tokenStorage->getToken());
        Assert::assertInstanceOf(UserWithRecoveryAccess::class, $token->getUser());
    }

    #[Then('a session must be not opened')]
    public function aSessionMustBeNotOpened(): void
    {
        $container = $this->symfonyKernel->getContainer()->get(GetTokenStorageService::class);
        if ($container->tokenStorage) {
            Assert::assertEmpty($token = $container->tokenStorage->getToken());
        }
    }

    #[Given('a user with password :password')]
    public function aUserWithPassword(string $password): void
    {
        $this->symfonyKernel->boot();

        $object = new User();

        $storedPassword = new StoredPassword();
        $storedPassword->setAlgo(PasswordAuthenticatedUser::class)
            ->setHashedPassword(
                new SodiumPasswordHasher()->hash($password)
            );

        $object->setId($id = 'userid');
        $object->setEmail('admin@teknoo.software')
            ->setFirstName('ad')
            ->setLastName('min')
            ->setRoles(['ROLE_USER'])
            ->setAuthData([$storedPassword]);

        $this->user = $object;
        $this->getObjectRepository()->setObject(['email' => 'admin@teknoo.software'], $object);
    }

    #[Given('an 2FA authentication with a TOTP provider not enabled')]
    public function anFaAuthenticationWithATotpProviderNotEnabled(): void
    {
        $this->user?->addAuthData(
            new TOTPAuth(
                provider: 'foo',
                topSecret: Base32::encodeUpperUnpadded(random_bytes(32)),
                period: 30,
                algorithm: 'sha1',
                digits: 6,
                enabled: false,
            )
        );
    }

    #[Given('an 2FA authentication with a TOTP provider enabled')]
    public function anFaAuthenticationWithATotpProviderEnabled(): void
    {
        $this->user?->addAuthData(
            new TOTPAuth(
                provider: 'foo',
                topSecret: 'bar',
                period: 30,
                algorithm: 'sha1',
                digits: 6,
                enabled: true,
            )
        );
    }

    #[When('the date in object must be :date')]
    public function theDateInObjectMustBe($date): void
    {
        Assert::assertEquals(
            $this->getObjectRepository()->getObject()->updatedAt,
            new DateTimeImmutable($date)
        );
    }

    #[Then('the date in object must be newer than :arg1')]
    public function theDateInObjectMustBeNewerThan($date): void
    {
        Assert::assertLessThan(
            $this->getObjectRepository()->getObject()->updatedAt,
            new DateTimeImmutable($date)
        );
    }

    #[Given('set current datetime to :date')]
    public function setCurrentDatetimeTo($date): void
    {
        $this->symfonyKernel->boot();
        $this->symfonyKernel->getContainer()->get(DatesService::class)?->setCurrentDate(new DateTime($date));
    }

    #[When('Symfony will receive a request to enable 2FA')]
    public function symfonyWillReceiveARequestToEnableFa(): void
    {
        $serverRequest = SfRequest::create(
            uri: 'https://foo.com/user/common/2fa/enable',
            method: 'GET',
            cookies: $this->cookies,
        );

        $this->runSymfony($serverRequest);
    }

    #[Then('the user have a disabled TOTPAuth configuration')]
    public function theUserHaveADisabledTotpauthConfiguration(): void
    {
        Assert::assertInstanceOf(ResponseInterface::class, $this->response);
        Assert::assertEquals(200, $this->response->getStatusCode());

        $json = json_decode((string) $this->response->getBody(), true);
        Assert::assertNotEmpty($json['topSecret'] ?? '');
        Assert::assertEquals('totp_custom', $json['provider'] ?? '');
        Assert::assertFalse($json['enabled'] ?? 'error');
    }

    #[When('Symfony will receive a valid 2FA Confirmation')]
    public function symfonyWillReceiveAValidFaConfirmation(): void
    {
        $serverRequest = SfRequest::create(
            uri: 'https://foo.com/user/common/2fa/validate',
            method: 'POST',
            cookies: $this->cookies,
            parameters: [
                'totp' => [
                    'code' => TOTP::createFromSecret(
                        secret: (string) $this->user?->getOneAuthData(TOTPAuth::class)->getTopSecret()
                    )->now()
                ],
            ],
        );

        $this->runSymfony($serverRequest);
    }

    #[Then('the user have an enabled TOTPAuth configuration')]
    public function theUserHaveAnEnabledTotpauthConfiguration(): void
    {
        Assert::assertInstanceOf(ResponseInterface::class, $this->response);
        Assert::assertEquals(200, $this->response->getStatusCode());

        $json = json_decode((string) $this->response->getBody(), true);
        Assert::assertNotEmpty($json['topSecret'] ?? '');
        Assert::assertEquals('totp_custom', $json['provider'] ?? '');
        Assert::assertTrue($json['enabled'] ?? 'error');
    }

    private function getMailerEvents(): MessageEvents
    {
        return $this->symfonyKernel->getContainer()->get('mailer.message_logger_listener')->getEvents();
    }

    #[Then('no notification must be sent')]
    public function noNotificationMustBeSent(): void
    {
        Assert::assertThat(
            $this->getMailerEvents(),
            new EmailCount(0),
        );
    }

    #[Then('a notification must be sent')]
    public function aNotificationMustBeSent(): void
    {
        Assert::assertThat(
            $this->getMailerEvents(),
            new EmailCount(1),
        );
    }

    #[When('the user click on the link in the notification')]
    public function theUserClickOnTheLinkInTheNotification(): void
    {
        $message = $this->getMailerEvents()->getMessages(null)[0];
        $context = $message->getContext();
        $actionUrl = $context['action_url'] ?? '';

        Assert::assertNotEmpty($actionUrl);

        $serverRequest = SfRequest::create($actionUrl, 'GET');

        $this->runSymfony($serverRequest);
    }
}
