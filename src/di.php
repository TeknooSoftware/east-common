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

namespace Teknoo\East\Common;

use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Stringable;
use Teknoo\East\Common\Contracts\DBSource\ManagerInterface;
use Teknoo\East\Common\Contracts\DBSource\Repository\MediaRepositoryInterface;
use Teknoo\East\Common\Contracts\DBSource\Repository\UserRepositoryInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\CreateJwtTokenEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\CreateJwtTokenFromFormEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\CreateObjectEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\DeleteApiKeyEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\DeletePasskeyEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\DeleteObjectEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\EditObjectEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\ListObjectEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\ManageApiKeysEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\ManagePasskeysEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\PasskeyRequestOptionsEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\MinifierCommandInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\MinifierEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\PrepareRecoveryAccessEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\RenderMediaEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\RenderOpenApiDocumentEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Plan\RenderStaticContentEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\CheckCsrfTokenInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\FormHandlingInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\FormProcessingInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\GetStreamFromMediaInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\ListObjectsAccessControlInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\ObjectAccessControlInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeRequestBodiesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeResponsesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\ListApiRoutesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\RedirectClientInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\RenderFormInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\SearchFormLoaderInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\User\JwtCreateTokenInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\User\LoadCurrentUserInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\User\NotifyUserAboutRecoveryAccessInterface;
use Teknoo\East\Common\Contracts\Rendering\LiveComponentBuilderInterface;
use Teknoo\East\Common\FrontAsset\Extensions\SourceLoader as SourceLoaderExtension;
use Teknoo\East\Common\Loader\MediaLoader;
use Teknoo\East\Common\Loader\UserLoader;
use Teknoo\East\Common\Middleware\LocaleMiddleware;
use Teknoo\East\Common\Recipe\Plan\CreateJwtTokenEndPoint;
use Teknoo\East\Common\Recipe\Plan\CreateJwtTokenFromFormEndPoint;
use Teknoo\East\Common\Recipe\Plan\CreateObjectEndPoint;
use Teknoo\East\Common\Recipe\Plan\DeleteApiKeyEndPoint;
use Teknoo\East\Common\Recipe\Plan\DeletePasskeyEndPoint;
use Teknoo\East\Common\Recipe\Plan\DeleteObjectEndPoint;
use Teknoo\East\Common\Recipe\Plan\EditObjectEndPoint;
use Teknoo\East\Common\Recipe\Plan\ListObjectEndPoint;
use Teknoo\East\Common\Recipe\Plan\ManageApiKeysEndPoint;
use Teknoo\East\Common\Recipe\Plan\ManagePasskeysEndPoint;
use Teknoo\East\Common\Recipe\Plan\PasskeyRequestOptionsEndPoint;
use Teknoo\East\Common\Recipe\Plan\MinifierCommand;
use Teknoo\East\Common\Recipe\Plan\MinifierEndPoint;
use Teknoo\East\Common\Recipe\Plan\PrepareRecoveryAccessEndPoint;
use Teknoo\East\Common\Recipe\Plan\RenderMediaEndPoint;
use Teknoo\East\Common\Recipe\Plan\RenderOpenApiDocumentEndPoint;
use Teknoo\East\Common\Recipe\Plan\RenderStaticContentEndPoint;
use Teknoo\East\Common\Recipe\Step\CreateObject;
use Teknoo\East\Common\Recipe\Step\DeleteObject;
use Teknoo\East\Common\Recipe\Step\ExtractOrder;
use Teknoo\East\Common\Recipe\Step\ExtractPage;
use Teknoo\East\Common\Recipe\Step\ExtractSlug;
use Teknoo\East\Common\Recipe\Step\FrontAsset\ComputePath;
use Teknoo\East\Common\Recipe\Step\FrontAsset\LoadPersistedAsset;
use Teknoo\East\Common\Recipe\Step\FrontAsset\LoadSource;
use Teknoo\East\Common\Recipe\Step\FrontAsset\MinifyAssets;
use Teknoo\East\Common\Recipe\Step\FrontAsset\PersistAsset;
use Teknoo\East\Common\Recipe\Step\FrontAsset\ReturnFile;
use Teknoo\East\Common\Recipe\Step\InitParametersBag;
use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\Common\Recipe\Step\JumpIf;
use Teknoo\East\Common\Recipe\Step\JumpIfNot;
use Teknoo\East\Common\Recipe\Step\LoadListObjects;
use Teknoo\East\Common\Recipe\Step\LoadMedia;
use Teknoo\East\Common\Recipe\Step\LoadObject;
use Teknoo\East\Common\Recipe\Step\Render;
use Teknoo\East\Common\Recipe\Step\RenderError;
use Teknoo\East\Common\Recipe\Step\RenderList;
use Teknoo\East\Common\Recipe\Step\SaveObject;
use Teknoo\East\Common\Recipe\Step\SendMedia;
use Teknoo\East\Common\Recipe\Step\SlugPreparation;
use Teknoo\East\Common\Recipe\Step\Stop;
use Teknoo\East\Common\Recipe\Step\User\FindUserByEmail;
use Teknoo\East\Common\Recipe\Step\User\PreparePasskeyCreation;
use Teknoo\East\Common\Recipe\Step\User\PreparePasskeyRequest;
use Teknoo\East\Common\Recipe\Step\User\PrepareRecoveryAccess;
use Teknoo\East\Common\Recipe\Step\User\RegisterPasskey;
use Teknoo\East\Common\Recipe\Step\User\RemoveApiKey;
use Teknoo\East\Common\Recipe\Step\User\RemovePasskey;
use Teknoo\East\Common\Recipe\Step\User\RemoveRecoveryAccess;
use Teknoo\East\Common\Service\DeletingService;
use Teknoo\East\Common\Service\FindSlugService;
use Teknoo\East\Common\Contracts\User\BearerTokenFactoryInterface;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\User\BearerTokenFactory;
use Teknoo\East\Common\User\RecoveryAccess\TimeLimitedToken;
use Teknoo\East\Common\Writer\MediaWriter;
use Teknoo\East\Common\Writer\UserWriter;
use Teknoo\East\Foundation\Extension\ManagerInterface as ExtensionManager;
use Teknoo\East\Foundation\Recipe\PlanInterface;
use Teknoo\East\Foundation\Template\EngineInterface;
use Teknoo\East\Foundation\Time\DatesService;
use Teknoo\Recipe\Recipe;
use Teknoo\Recipe\RecipeInterface as OriginalRecipeInterface;

use function DI\add;
use function DI\create;
use function DI\decorate;
use function DI\factory;
use function DI\get;
use function DI\value;

return [
    // The view rendered by `Render`: only the route and the steps of a recipe give it, never the query or the body of a
    // request. An application that defines again this list must keep them
    'teknoo.east.processor.protected_parameters' => add([
        'objectViewKey',
        'objectInstance',
        'viewParameters',
    ]),

    'teknoo.east.common.get_default_error_template' => factory(
        static function (ContainerInterface $container): Stringable {
            $defaultErrorTemplate = null;
            if ($container->has('teknoo.east.common.plan.default_error_template')) {
                $defaultErrorTemplate = $container->get('teknoo.east.common.plan.default_error_template');
            }

            return new class ((string) $defaultErrorTemplate) implements \Stringable {
                public function __construct(
                    private string $defaultErrorTemplate = '',
                ) {
                }

                public function __toString(): string
                {
                    return $this->defaultErrorTemplate;
                }
            };
        }
    ),

    //Loaders
    UserLoader::class => create(UserLoader::class)
        ->constructor(get(UserRepositoryInterface::class)),
    MediaLoader::class => create(MediaLoader::class)
        ->constructor(get(MediaRepositoryInterface::class)),

    //Writer
    UserWriter::class => create(UserWriter::class)
        ->constructor(get(ManagerInterface::class), get(DatesService::class)),
    MediaWriter::class => create(MediaWriter::class)
        ->constructor(get(ManagerInterface::class), get(DatesService::class)),

    //Deleting
    'teknoo.east.common.deleting.user' => create(DeletingService::class)
        ->constructor(get(UserWriter::class), get(DatesService::class)),
    'teknoo.east.common.deleting.media' => create(DeletingService::class)
        ->constructor(get(MediaWriter::class), get(DatesService::class)),

    //Service
    FindSlugService::class => create(FindSlugService::class),
    DatesService::class => create(DatesService::class),

    //User
    'teknoo.east.common.user.recovery.time_limited.delay' => '1 hour',
    TimeLimitedToken::class => create(TimeLimitedToken::class)
        ->constructor(
            get(DatesService::class),
            get('teknoo.east.common.user.recovery.time_limited.delay'),
        ),

    'teknoo.east.common.user.bearer_tokens.token_prefix' => '',
    'teknoo.east.common.user.bearer_tokens.prefer_real_date' => false,
    BearerTokenFactoryInterface::class => get(BearerTokenFactory::class),
    BearerTokenFactory::class => create(BearerTokenFactory::class)
        ->constructor(
            get(DatesService::class),
            get('teknoo.east.common.user.bearer_tokens.token_prefix'),
            get('teknoo.east.common.user.bearer_tokens.prefer_real_date'),
        ),

    //Middleware

    PlanInterface::class => decorate(static function (PlanInterface $previous, ContainerInterface $container) {
        /** @var InitParametersBag $initParametersBag */
        $initParametersBag = $container->get(InitParametersBag::class);
        $previous->add(
            action: $initParametersBag,
            position: 4,
        );

        /** @var LocaleMiddleware $localeMiddleware */
        $localeMiddleware = $container->get(LocaleMiddleware::class);
        $previous->add(
            action: $localeMiddleware->execute(...),
            position: LocaleMiddleware::MIDDLEWARE_PRIORITY,
        );

        return $previous;
    }),

    //Front Asset
    SourceLoaderExtension::class => create()
        ->constructor(
            get(ExtensionManager::class)
        ),

    'teknoo.east.common.rendering.clean_html' => value(false),
    'teknoo.east.common.rendering.clean_html.configuration' => value(
        [
            'drop-empty-elements' => false,
            'indent' => true,
            'output-xhtml' => false,
            'wrap' => 200,
        ]
    ),

    //Steps
    CreateObject::class => create(),
    DeleteObject::class => create()
        ->constructor(
            get(DeletingService::class)
        ),
    ExtractOrder::class => create(),
    ExtractPage::class => create(),
    ExtractSlug::class => create(),
    InitParametersBag::class => create(),
    JumpIf::class => create(),
    JumpIfNot::class => create(),
    LoadListObjects::class => create(),
    LoadMedia::class => create()
        ->constructor(
            get(MediaLoader::class)
        ),
    LoadObject::class => create(),
    Render::class => static function (ContainerInterface $container): Render {
        $render = new Render(
            $container->get(EngineInterface::class),
            $container->get(StreamFactoryInterface::class),
            $container->get(ResponseFactoryInterface::class),
            $container->get('teknoo.east.common.rendering.clean_html'),
        );

        if ($container->has('teknoo.east.common.rendering.clean_html.configuration')) {
            $render->setTidyConfig($container->get('teknoo.east.common.rendering.clean_html.configuration'));
        }

        if ($container->has(LiveComponentBuilderInterface::class)) {
            $render->setLiveComponentBuilder($container->get(LiveComponentBuilderInterface::class));
        }

        return $render;
    },
    RenderError::class => static function (ContainerInterface $container): RenderError {
        $renderError = new RenderError(
            $container->get(EngineInterface::class),
            $container->get(StreamFactoryInterface::class),
            $container->get(ResponseFactoryInterface::class),
            $container->get('teknoo.east.common.rendering.clean_html'),
        );

        if ($container->has('teknoo.east.common.rendering.clean_html.configuration')) {
            $renderError->setTidyConfig($container->get('teknoo.east.common.rendering.clean_html.configuration'));
        }

        if ($container->has(LiveComponentBuilderInterface::class)) {
            $renderError->setLiveComponentBuilder($container->get(LiveComponentBuilderInterface::class));
        }

        return $renderError;
    },
    RenderList::class => static function (ContainerInterface $container): RenderList {
        $renderList = new RenderList(
            $container->get(EngineInterface::class),
            $container->get(StreamFactoryInterface::class),
            $container->get(ResponseFactoryInterface::class),
            $container->get('teknoo.east.common.rendering.clean_html'),
        );

        if ($container->has('teknoo.east.common.rendering.clean_html.configuration')) {
            $renderList->setTidyConfig($container->get('teknoo.east.common.rendering.clean_html.configuration'));
        }

        if ($container->has(LiveComponentBuilderInterface::class)) {
            $renderList->setLiveComponentBuilder($container->get(LiveComponentBuilderInterface::class));
        }

        return $renderList;
    },
    SaveObject::class => create(),
    SendMedia::class => create()
        ->constructor(
            get(ResponseFactoryInterface::class)
        ),
    SlugPreparation::class => create()
        ->constructor(
            get(FindSlugService::class)
        ),
    Stop::class => create(),
    ComputePath::class => static function (ContainerInterface $container): ComputePath {
        $finalAssetsLocation = '';
        if ($container->has('teknoo.east.common.assets.final_location')) {
            $finalAssetsLocation = $container->get('teknoo.east.common.assets.final_location');
        }

        return new ComputePath(
            finalAssetsLocation: $finalAssetsLocation,
        );
    },
    LoadPersistedAsset::class => create(),
    LoadSource::class => create(),
    MinifyAssets::class => create(),
    PersistAsset::class => create(),
    ReturnFile::class => create()
        ->constructor(
            get(StreamFactoryInterface::class),
            get(ResponseFactoryInterface::class),
        ),
    FindUserByEmail::class => create(),
    PrepareRecoveryAccess::class => create(),
    PreparePasskeyRequest::class => create()->constructor(get(PasskeyCeremonyInterface::class)),
    PreparePasskeyCreation::class => create()->constructor(get(PasskeyCeremonyInterface::class)),
    RegisterPasskey::class => create()->constructor(get(PasskeyCeremonyInterface::class)),
    RemoveApiKey::class => create(),
    RemovePasskey::class => create(),
    RemoveRecoveryAccess::class => create(),

    //Base recipe
    OriginalRecipeInterface::class . ':CRUD' => get(OriginalRecipeInterface::class),
    OriginalRecipeInterface::class . ':Static' => get(OriginalRecipeInterface::class),
    OriginalRecipeInterface::class . ':Asset' => get(OriginalRecipeInterface::class),
    OriginalRecipeInterface::class . ':Auth' => get(OriginalRecipeInterface::class),
    OriginalRecipeInterface::class => get(Recipe::class),
    Recipe::class => create(),

    //Plan
    CreateObjectEndPointInterface::class => get(CreateObjectEndPoint::class),
    CreateObjectEndPoint::class => static function (
        ContainerInterface $container,
    ): CreateObjectEndPoint {
        $accessControl = null;
        if ($container->has(ObjectAccessControlInterface::class)) {
            $accessControl = $container->get(ObjectAccessControlInterface::class);
        }

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new CreateObjectEndPoint(
            $container->get(OriginalRecipeInterface::class . ':CRUD'),
            $container->get(CreateObject::class),
            $container->get(FormHandlingInterface::class),
            $container->get(FormProcessingInterface::class),
            $container->get(SlugPreparation::class),
            $container->get(SaveObject::class),
            $container->get(RedirectClientInterface::class),
            $container->get(RenderFormInterface::class),
            $container->get(RenderError::class),
            $accessControl,
            $defaultErrorTemplate,
        );
    },
    DeleteObjectEndPointInterface::class => get(DeleteObjectEndPoint::class),
    DeleteObjectEndPoint::class => static function (
        ContainerInterface $container,
    ): DeleteObjectEndPoint {
        $accessControl = null;
        if ($container->has(ObjectAccessControlInterface::class)) {
            $accessControl = $container->get(ObjectAccessControlInterface::class);
        }

        $checkCsrfToken = null;
        if ($container->has(CheckCsrfTokenInterface::class)) {
            $checkCsrfToken = $container->get(CheckCsrfTokenInterface::class);
        }

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new DeleteObjectEndPoint(
            $container->get(OriginalRecipeInterface::class . ':CRUD'),
            $container->get(LoadObject::class),
            $container->get(DeleteObject::class),
            $container->get(JumpIf::class),
            $container->get(RedirectClientInterface::class),
            $container->get(Render::class),
            $container->get(RenderError::class),
            $accessControl,
            $defaultErrorTemplate,
            checkCsrfToken: $checkCsrfToken,
        );
    },
    EditObjectEndPointInterface::class => get(EditObjectEndPoint::class),
    EditObjectEndPoint::class => static function (
        ContainerInterface $container,
    ): EditObjectEndPoint {
        $accessControl = null;
        if ($container->has(ObjectAccessControlInterface::class)) {
            $accessControl = $container->get(ObjectAccessControlInterface::class);
        }

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new EditObjectEndPoint(
            $container->get(OriginalRecipeInterface::class . ':CRUD'),
            $container->get(LoadObject::class),
            $container->get(FormHandlingInterface::class),
            $container->get(FormProcessingInterface::class),
            $container->get(SlugPreparation::class),
            $container->get(SaveObject::class),
            $container->get(RenderFormInterface::class),
            $container->get(RenderError::class),
            $accessControl,
            $defaultErrorTemplate,
        );
    },
    ListObjectEndPointInterface::class => get(ListObjectEndPoint::class),
    ListObjectEndPoint::class => static function (
        ContainerInterface $container,
    ): ListObjectEndPoint {
        $formLoader = null;
        if ($container->has(SearchFormLoaderInterface::class)) {
            $formLoader = $container->get(SearchFormLoaderInterface::class);
        }

        $accessControl = null;
        if ($container->has(ListObjectsAccessControlInterface::class)) {
            $accessControl = $container->get(ListObjectsAccessControlInterface::class);
        }

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new ListObjectEndPoint(
            $container->get(OriginalRecipeInterface::class . ':CRUD'),
            $container->get(ExtractPage::class),
            $container->get(ExtractOrder::class),
            $container->get(LoadListObjects::class),
            $container->get(RenderList::class),
            $container->get(RenderError::class),
            $formLoader,
            $accessControl,
            $defaultErrorTemplate,
        );
    },
    MinifierCommandInterface::class => get(MinifierCommand::class),
    MinifierCommand::class => create()
        ->constructor(
            get(OriginalRecipeInterface::class . ':CRUD'),
            get(LoadSource::class),
            get(MinifyAssets::class),
            get(PersistAsset::class),
        ),
    MinifierEndPointInterface::class => get(MinifierEndPoint::class),
    MinifierEndPoint::class => static function (
        ContainerInterface $container,
    ): MinifierEndPoint {

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new MinifierEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Asset'),
            $container->get(ComputePath::class),
            $container->get(LoadPersistedAsset::class),
            $container->get(JumpIf::class),
            $container->get(LoadSource::class),
            $container->get(MinifyAssets::class),
            $container->get(PersistAsset::class),
            $container->get(ReturnFile::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    PrepareRecoveryAccessEndPointInterface::class => get(PrepareRecoveryAccessEndPoint::class),
    PrepareRecoveryAccessEndPoint::class => static function (
        ContainerInterface $container
    ): PrepareRecoveryAccessEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new PrepareRecoveryAccessEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(CreateObject::class),
            $container->get(FormHandlingInterface::class),
            $container->get(FormProcessingInterface::class),
            $container->get(FindUserByEmail::class),
            $container->get(JumpIfNot::class),
            $container->get(RemoveRecoveryAccess::class),
            $container->get(PrepareRecoveryAccess::class),
            $container->get(SaveObject::class),
            $container->get(NotifyUserAboutRecoveryAccessInterface::class),
            $container->get(Render::class),
            $container->get(Stop::class),
            $container->get(RenderFormInterface::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    CreateJwtTokenEndPointInterface::class => get(CreateJwtTokenEndPoint::class),
    CreateJwtTokenEndPoint::class => static function (
        ContainerInterface $container
    ): CreateJwtTokenEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new CreateJwtTokenEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(CreateObject::class),
            $container->get(JwtCreateTokenInterface::class),
            $container->get(Render::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    CreateJwtTokenFromFormEndPointInterface::class => get(CreateJwtTokenFromFormEndPoint::class),
    CreateJwtTokenFromFormEndPoint::class => static function (
        ContainerInterface $container
    ): CreateJwtTokenFromFormEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new CreateJwtTokenFromFormEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(CreateObject::class),
            $container->get(FormHandlingInterface::class),
            $container->get(FormProcessingInterface::class),
            $container->get(JwtCreateTokenInterface::class),
            $container->get(Render::class),
            $container->get(Stop::class),
            $container->get(RenderFormInterface::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    ManageApiKeysEndPointInterface::class => get(ManageApiKeysEndPoint::class),
    ManageApiKeysEndPoint::class => static function (
        ContainerInterface $container
    ): ManageApiKeysEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new ManageApiKeysEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(CreateObject::class),
            $container->get(LoadCurrentUserInterface::class),
            $container->get(FormHandlingInterface::class),
            $container->get(FormProcessingInterface::class),
            $container->get(SaveObject::class),
            $container->get(RenderFormInterface::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    DeleteApiKeyEndPointInterface::class => get(DeleteApiKeyEndPoint::class),
    DeleteApiKeyEndPoint::class => static function (
        ContainerInterface $container
    ): DeleteApiKeyEndPoint {
        $checkCsrfToken = null;
        if ($container->has(CheckCsrfTokenInterface::class)) {
            $checkCsrfToken = $container->get(CheckCsrfTokenInterface::class);
        }

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new DeleteApiKeyEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(LoadCurrentUserInterface::class),
            $container->get(RemoveApiKey::class),
            $container->get(SaveObject::class),
            $container->get(RedirectClientInterface::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
            checkCsrfToken: $checkCsrfToken,
        );
    },

    ManagePasskeysEndPointInterface::class => get(ManagePasskeysEndPoint::class),
    ManagePasskeysEndPoint::class => static function (
        ContainerInterface $container
    ): ManagePasskeysEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new ManagePasskeysEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(CreateObject::class),
            $container->get(LoadCurrentUserInterface::class),
            $container->get(FormHandlingInterface::class),
            $container->get(FormProcessingInterface::class),
            $container->get(RegisterPasskey::class),
            $container->get(SaveObject::class),
            $container->get(PreparePasskeyCreation::class),
            $container->get(RenderFormInterface::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    DeletePasskeyEndPointInterface::class => get(DeletePasskeyEndPoint::class),
    DeletePasskeyEndPoint::class => static function (
        ContainerInterface $container
    ): DeletePasskeyEndPoint {
        $checkCsrfToken = null;
        if ($container->has(CheckCsrfTokenInterface::class)) {
            $checkCsrfToken = $container->get(CheckCsrfTokenInterface::class);
        }

        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new DeletePasskeyEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(LoadCurrentUserInterface::class),
            $container->get(RemovePasskey::class),
            $container->get(SaveObject::class),
            $container->get(RedirectClientInterface::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
            checkCsrfToken: $checkCsrfToken,
        );
    },

    PasskeyRequestOptionsEndPointInterface::class => get(PasskeyRequestOptionsEndPoint::class),
    PasskeyRequestOptionsEndPoint::class => static function (
        ContainerInterface $container
    ): PasskeyRequestOptionsEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new PasskeyRequestOptionsEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Auth'),
            $container->get(PreparePasskeyRequest::class),
            $container->get(Render::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    RenderStaticContentEndPointInterface::class => get(RenderStaticContentEndPoint::class),
    RenderStaticContentEndPoint::class => static function (
        ContainerInterface $container,
    ): RenderStaticContentEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        return new RenderStaticContentEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Static'),
            $container->get(Render::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
        );
    },

    BuildOpenApiDocument::class => create(),

    RenderOpenApiDocumentEndPointInterface::class => get(RenderOpenApiDocumentEndPoint::class),
    RenderOpenApiDocumentEndPoint::class => static function (
        ContainerInterface $container,
    ): RenderOpenApiDocumentEndPoint {
        $defaultErrorTemplate = $container->get('teknoo.east.common.get_default_error_template');

        $describeResponses = null;
        if ($container->has(DescribeResponsesInterface::class)) {
            $describeResponses = $container->get(DescribeResponsesInterface::class);
        }

        return new RenderOpenApiDocumentEndPoint(
            $container->get(OriginalRecipeInterface::class . ':Static'),
            $container->get(ListApiRoutesInterface::class),
            $container->get(DescribeRequestBodiesInterface::class),
            $container->get(BuildOpenApiDocument::class),
            $container->get(Render::class),
            $container->get(RenderError::class),
            $defaultErrorTemplate,
            $describeResponses,
        );
    },

    RenderMediaEndPointInterface::class => get(RenderMediaEndPoint::class),
    RenderMediaEndPoint::class => create()
        ->constructor(
            get(OriginalRecipeInterface::class),
            get(LoadMedia::class),
            get(GetStreamFromMediaInterface::class),
            get(SendMedia::class),
            get(RenderError::class)
        ),
];
