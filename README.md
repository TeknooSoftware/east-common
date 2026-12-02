Teknoo Software - Common library
=================================

[![Latest Stable Version](https://poser.pugx.org/teknoo/east-common/v/stable)](https://packagist.org/packages/teknoo/east-common)
[![Latest Unstable Version](https://poser.pugx.org/teknoo/east-common/v/unstable)](https://packagist.org/packages/teknoo/east-common)
[![Total Downloads](https://poser.pugx.org/teknoo/east-common/downloads)](https://packagist.org/packages/teknoo/east-common)
[![License](https://poser.pugx.org/teknoo/east-common/license)](https://packagist.org/packages/teknoo/east-common)
[![PHPStan](https://img.shields.io/badge/PHPStan-enabled-brightgreen.svg?style=flat)](https://github.com/phpstan/phpstan)

Universal package, following the #East programming philosophy, build on Teknoo/East-Foundation (and Teknoo/Recipe),
and providing components (user management, object persistence, template rendering, ..) for the creation of web 
application or website.

This project is a fork of `East Website` to separate the CMS (admin, front and translation) and all others base 
components helpful to build a website or a webapp (objet persistence and CRUD operations, template rendering, user
management and authentification).

Example with Symfony 
--------------------

```yaml
#These operations are not required with teknoo/east-common-symfony

#config/packages/di_bridge.yaml:
di_bridge:
    compilation_path: '%kernel.project_dir%/var/cache/phpdi'
    definitions:
      - '%kernel.project_dir%/config/di.php'

#config/packages/east_foundation.yaml:
di_bridge:
    definitions:
        - '%kernel.project_dir%/vendor/teknoo/east-foundation/src/di.php'
        - '%kernel.project_dir%/vendor/teknoo/east-foundation/infrastructures/symfony/config/di.php'
        - '%kernel.project_dir%/vendor/teknoo/east-foundation/infrastructures/symfony/config/laminas_di.php'
    import:
        Psr\Log\LoggerInterface: 'logger'

#config/packages/east_common_di.yaml:
di_bridge:
    definitions:
        - '%kernel.project_dir%/vendor/teknoo/east-common/src/di.php'
        - '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/doctrine/di.php'
        - '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/symfony/config/di.php'
        - '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/symfony/config/laminas_di.php'
        - '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/di.php'
    import:
        Doctrine\Persistence\ObjectManager: 'doctrine_mongodb.odm.default_document_manager'

#bundles.php
...
Teknoo\DI\SymfonyBridge\DIBridgeBundle::class => ['all' => true],
Teknoo\East\FoundationBundle\EastFoundationBundle::class => ['all' => true],
Teknoo\East\CommonBundle\TeknooEastCommonBundle::class => ['all' => true],

#In doctrine config (east_common_doctrine_mongodb.yaml)
doctrine_mongodb:
    document_managers:
        default:
            auto_mapping: true
            mappings:
                TeknooEastCommon:
                    type: 'xml'
                    dir: '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/doctrine/config/universal'
                    is_bundle: false
                    prefix: 'Teknoo\East\Common\Object'
                TeknooEastCommonDoctrine:
                    type: 'xml'
                    dir: '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/doctrine/config/doctrine'
                    is_bundle: false
                    prefix: 'Teknoo\East\Common\Doctrine\Object'

#In security.yaml
security:
    #...
    providers:
        with_password:
            id: 'Teknoo\East\CommonBundle\Provider\PasswordAuthenticatedUserProvider'

    password_hashers:
        Teknoo\East\CommonBundle\Object\PasswordAuthenticatedUser:
            algorithm: '%teknoo.east.common.bundle.password_authenticated_user_provider.default_algo%'


#In routes/common.yaml
admin_common:
    resource: '@TeknooEastCommonBundle/config/admin_routing.yaml'
    prefix: '/admin'

common:
    resource: '@TeknooEastCommonBundle/config/routing.yaml'
```

CSRF protection of routes deleting objects or disabling the 2FA
---------------------------------------------------------------

The routes shipped by the bundle which delete an object (`_teknoo_common_admin_user_delete`,
`_teknoo_common_admin_media_delete`) or disable the 2FA (`_teknoo_common_2fa_totp_disable`,
`_teknoo_common_2fa_google_disable`) check a CSRF token, with the Symfony CSRF protection (`framework.csrf_protection`
must be enabled). The token id is defined by the route's default `csrfTokenId`, and the token is read from the field
`_token` (the default `csrfTokenField` changes it) of the body, or else of the query string. An invalid or a missing
token returns a 403 error. Routes without `csrfTokenId`, like JSON APIs authenticated by a JWT token, are not checked.
The check is done by the step registered for `Teknoo\East\Common\Contracts\Recipe\Step\CheckCsrfTokenInterface`: the
bundle registers its Symfony implementation, without this bundle, applications must register their own.

Deleting routes still accept `GET` requests, so links can be kept, with the token in the query string:

```twig
<a href="{{ path('_teknoo_common_admin_user_delete', {
    'id': user.id,
    '_token': csrf_token('teknoo_east_common_admin_delete')
}) }}">Delete</a>
```

`_teknoo_common_api_keys_delete`, deleting an API key of the signed in user, checks the CSRF token
`teknoo_east_common_api_keys_delete`, with `'_token': csrf_token('teknoo_east_common_api_keys_delete')`.

Disabling the 2FA only accepts `POST` requests, from a form:

```twig
<form method="post" action="{{ path('_teknoo_common_2fa_totp_disable') }}">
    <input type="hidden" name="_token" value="{{ csrf_token('teknoo_east_common_2fa_disable') }}">
    <button type="submit">Disable</button>
</form>
```

The check can be disabled when importing routes, or enabled on your own routes using the endpoints
`teknoo.east.common.endpoint.crud.delete` and `teknoo.east.common.endpoint.2fa_totp_disable`:

```yaml
#In routes/common.yaml
admin_common:
    resource: '@TeknooEastCommonBundle/config/admin_routing.yaml'
    prefix: '/admin'
    defaults:
        csrfTokenId: ~
```

Enable third party authentication with an OAuth2 Provider (example with Gitlab)
-------------------------------------------------------------------------------

```yaml
//In security.yaml
security:
    providers:
        //...
        # Third party user provider
        from_third_party:
            id: 'Teknoo\East\CommonBundle\Provider\ThirdPartyAuthenticatedUserProvider'
    firewalls:
        # disables authentication for assets and the profiler, adapt it according to your needs
        //...
        admin_gitlab_login:
            pattern: '^/oauth2/gitlab/login$'
            security: false

        #require admin role for all others pages
        restricted_area:
            //...
            # Enable oauth2 authenticator for this form
            custom_authenticators:
                - '%teknoo.east.common.bundle.security.authenticator.oauth2.class%'

//In knpu_oauth2_client.yaml
knpu_oauth2_client:
    clients:
        # will create service: "knpu.oauth2.client.gitlab"
        # an instance of: KnpU\OAuth2ClientBundle\Client\Provider\GitlabClient
        # composer require omines/oauth2-gitlab
        gitlab:
            # must be "gitlab" - it activates that type!
            type: gitlab
            # add and set these environment variables in your .env files
            client_id: '%env(OAUTH_GITLAB_CLIENT_ID)%'
            client_secret: '%env(OAUTH_GITLAB_CLIENT_SECRET)%'
            # a route name you'll create
            redirect_route: admin_connect_gitlab_check
            redirect_params: {}
            # Base installation URL, modify this for self-hosted instances
            domain: '%env(OAUTH_GITLAB_URL)%'

//In service.yaml
services:
    Teknoo\East\CommonBundle\EndPoint\ConnectEndPoint:
        class: 'Teknoo\East\CommonBundle\EndPoint\ConnectEndPoint'
        arguments:
          - '@KnpU\OAuth2ClientBundle\Client\ClientRegistry'
          - 'gitlab'
          - ['read_user']
        calls:
          - ['setResponseFactory', ['@Psr\Http\Message\ResponseFactoryInterface']]
          - ['setRouter', ['@router']]
        public: true

    Teknoo\East\CommonBundle\Contracts\Security\Authenticator\UserConverterInterface:
        class: 'App\Security\Authenticator\UserConverter'
```

```php
//In src/Security\Authenticator\UserConverter.php
<?php

declare(strict_types=1);

namespace App\Security\Authenticator;

use DomainException;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use Omines\OAuth2\Client\Provider\GitlabResourceOwner;
use Teknoo\East\Common\Object\User;
use Teknoo\East\CommonBundle\Contracts\Security\Authenticator\UserConverterInterface;
use Teknoo\Recipe\Promise\PromiseInterface;

class UserConverter implements UserConverterInterface
{
    public function extractEmail(ResourceOwnerInterface $owner, PromiseInterface $promise): UserConverterInterface
    {
        if (!$owner instanceof GitlabResourceOwner) {
            $promise->fail(new DomainException('Resource not manager'));

            return $this;
        }

        $promise->success($owner->getEmail());

        return $this;
    }

    public function convertToUser(ResourceOwnerInterface $owner, PromiseInterface $promise): UserConverterInterface
    {
        if (!$owner instanceof GitlabResourceOwner) {
            $promise->fail(new DomainException('Resource not manager'));

            return $this;
        }

        $promise->success(
            (new User())->setEmail($owner->getEmail())
                ->setLastName($owner->getName())
                ->setFirstName($owner->getUsername())
        );

        return $this;
    }
}
```

```yaml
//In routes/gitlab.yaml
admin_connect_gitlab_login:
    path: '/oauth2/gitlab/login'
    defaults:
        _controller: 'Teknoo\East\CommonBundle\EndPoint\ConnectEndPoint'

admin_connect_gitlab_check:
    path: '/oauth2/gitlab/check'
    defaults:
        _controller: 'teknoo.east.common.endpoint.static'
        template: '@@TeknooEastCommon/Admin/index.html.twig'
        errorTemplate: '@@TeknooEastCommon/Error/404.html.twig'
        _oauth_client_key: gitlab
```

```
//In your template, create a link with {{ path('admin_connect_gitlab_login') }}
```

Render JSON API responses
-------------------------

East Common's endpoints support JSON APIs. Add `api: 'json'` to a route's defaults, and use `.json.twig` templates
for `template` and `errorTemplate`. CSRF protection is disabled in this mode, and bodies can be sent as JSON (with the
header `Content-Type: application/json`), urlencoded or multipart. With a JSON body, the key `publish` publishes a
publishable object.

When `symfony/serializer` (enabled in `framework.serializer`) and `symfony/twig-bundle` (7.3 or later, the extensions
use Twig attributes) are installed, these Twig filters render JSON with the envelope `{"meta": {...}, "data": ...}`.
Objects are normalized by the East Foundation normalizer according to the groups passed in the context:

* `east_api_object_serialization(context, format, meta, parentObject)`: serializes an object or an array. The id and
  the root class of the identified object (or of the parent object) are added to `meta`.
* `east_api_collection_serialization(page, pageCount, context, format, meta)`: serializes a paginated collection,
  with `totalPages`, `page` and `count` in `meta`.
* `east_api_object_with_form_serialization(formView, context, format, meta, parentObject)`: serializes an object
  edited by a form, or, when the form or one of its fields has errors (bubbled or not), the form's errors, as
  `{"meta": {"errors": true}, "data": {".field": "message"}}`.
* `east_api_error_serialization(format, meta)`: serializes an error, as
  `{"meta": {"error": true}, "data": {"code": 404, "message": "..."}}`. Previous errors are listed in
  `data.previous`, with their code and their message. The class, the file, the line and the trace of errors are never
  exported. Messages of server errors (5xx), previous errors included, are hidden unless the parameter
  `teknoo.east.common.rendering.api.expose_server_error_message` is set to `true`.
* The function `east_api_form_errors(formView)` returns all errors of a form, indexed by the field's path.

The bundle ships these templates, which applications can override in `templates/bundles/TeknooEastCommonBundle/`:

* `@TeknooEastCommon/Error/default.json.twig`
* `@TeknooEastCommon/api/AdminUser/{list,item,deleted}.json.twig`
* `@TeknooEastCommon/api/AdminMedia/{list,item,deleted}.json.twig`

```yaml
#In routes/api.yaml
my_api_user_list:
    path: '/api/v1/admin/users'
    methods: ['GET']
    defaults:
        _controller: 'teknoo.east.common.endpoint.crud.list'
        api: 'json'
        defaultOrderDirection: 'ASC'
        errorTemplate: '@@TeknooEastCommon/Error/default.json.twig'
        itemsPerPage: 20
        loader: '@Teknoo\East\Common\Loader\UserLoader'
        template: '@@TeknooEastCommon/api/AdminUser/list.json.twig'
```

Describe the JSON API with an OpenAPI document
----------------------------------------------

East Common builds an OpenAPI 3.1 document from the routes of the application. A route is in the document when its
default `api` is not empty and its path matches one of the patterns `openApiPaths` (regular expressions, like the
`path` of `access_control`). Each operation is deduced from the defaults of its route, as the endpoints of East Common
use them:

* the path parameters, and one operation for each method (`GET` when the route accepts all methods);
* `itemsPerPage`: a list, with the query parameters `page`, `order` and `direction`, and the collection envelope;
* `formClass`: a body for `POST`, `PUT` and `PATCH`, and a `400` with the errors of the form. The body is described
  from the fields of the form, built as in the API with the `formOptions` of the route, completed by the key
  `formOptions` of the route option `openapi`. No field is required: a missing field keeps its value. Only static
  choices are listed, never the choices of a `choice_loader`. A form that needs the values of a request to be built is
  not described;
* `formClass`, `objectClass` and `route`: a creation, answered by a redirection `302`;
* `route` without `template`: a redirection `302`;
* the error envelope for the `4XX` and `5XX` responses;
* `template`: the `data` of the answer `200`, read in the template without rendering it. The first filter
  `east_api_*` (or of a subclass) whose meta has no `error: true` gives the envelope and the `groups` of its context.
  The class of the data is `objectClass`, or the class of the PHPDoc `@implements LoaderInterface<X>` of the loader,
  described from its attributes `#[Normalize]` with the `SchemaDescriber` of East Foundation, in the component
  `<ShortName>.<groups>`. A hash written in the template gives its keys. Groups or values computed in the template
  leave the data free. Install `symfony/type-info` to read a short class name in the PHPDoc of the loader;
* the class of the object of the route (`objectClass` or the loader): the tag of the operations, like `Space Project`,
  and their summary: `List`, `Create`, `Edit`, `Delete` or `Get`, followed by the tag.

The route option `openapi` completes the deduced operation (`summary`, `description`, `tags`, `security`,
`requestBody`, `responses`): a map is merged, a list or a `schema` replaces the deduced one. `openapi: false` removes
a route. Do not set this option on an import: Symfony replaces the whole option of each imported route.

Import `openapi_document_routing.yaml` with all its defaults, even when they are empty: the query and the body of a
request cannot change them. The document is served at `<prefix>/openapi.json`, without the envelope `{meta, data}`.
Put this route in a firewall that the readers of the document can reach.

```yaml
#In routes/common.yaml
_east_common_openapi_document:
    resource: '@TeknooEastCommonBundle/config/openapi_document_routing.yaml'
    prefix: '/documentation/api'
    defaults:
        openApiTitle: 'My application'
        openApiVersion: '1.0.0'
        openApiDescription: ''
        openApiPaths: ['^/api/']
        openApiSecuritySchemes:
            bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' }
```

Import `openapi_ui_routing.yaml` to show the document with Swagger UI. East Common ships no file of Swagger UI and
uses no CDN: copy `swagger-ui.css` and `swagger-ui-bundle.js` from the folder `dist/` of a fixed release of
[Swagger UI](https://github.com/swagger-api/swagger-ui/releases), with its license, into the public folder of the
application. The defaults `openApiUrl`, `swaggerUiCss` and `swaggerUiJs` give their URLs and the URL of the document
to the page of the bundle. The page reads them in the defaults of the route: the query of a request cannot change them.

```yaml
#In routes/common.yaml
_east_common_openapi_ui:
    resource: '@TeknooEastCommonBundle/config/openapi_ui_routing.yaml'
    prefix: '/documentation/api'
    trailing_slash_on_root: false
    defaults:
        errorTemplate: '@@App/Error/<error>.html.twig'
        openApiUrl: '/documentation/api/openapi.json'
        swaggerUiCss: '/libs/swagger-ui/swagger-ui.css'
        swaggerUiJs: '/libs/swagger-ui/swagger-ui-bundle.js'
```

To show Swagger UI in the layout of the application, give instead your own `template`, which includes
`@TeknooEastCommon/OpenApi/swagger-ui.fragment.html.twig` with `only` and the variables `openApiUrl`, `swaggerUiCss`,
`swaggerUiJs`, and `nonce` for a Content-Security-Policy with nonces. Give `deepLinking: false` when the layout has a
`<base>` element: Swagger UI puts the operation opened in the URL of the page, relative to this element. Give these
variables values that the request cannot change: never view parameters filled from the query or the body.

Authenticate API clients with API keys and JWT tokens
-----------------------------------------------------

East Common can authenticate the clients of a JSON API with JWT tokens, thanks to
[lexik/jwt-authentication-bundle](https://github.com/lexik/LexikJWTAuthenticationBundle). This bundle is not
required by East Common: install it (`composer require lexik/jwt-authentication-bundle`) only to use this feature.
A JWT token can be obtained in two ways:

* From an API key: a signed in user creates keys from a web page. An API client then logs in with a key, without the
  user's password and without 2FA, on a `json_login` route: the username is `key name:email` and the token is the
  secret of the key. The secret is displayed only once, when the key is created: only its hash is stored, in an
  `ApiKeyToken` owned by the `ApiKeysAuth` of the user. A key has an expiration date.
* From a web form, for a signed in user, or from the API, with a valid JWT token, to get a new one.

The `json_login` authenticator of Symfony ignores requests which are not in JSON, and the JWT authenticator then
answers `401 JWT Token not found`. The login route shipped by East Common declares the format `json`, so the body of
the login request is read as JSON even when the client does not send the header `Content-Type: application/json`.

Authentication failures are rendered like other errors of a JSON API, as
`{"meta": {"error": true}, "data": {"code": 401, "message": "..."}}`: East Common listens to the failures dispatched by
lexik/jwt-authentication-bundle (JWT token not found, invalid or expired). To get the same response when a login
fails, set the failure handler of this bundle on the `json_login` authenticator, as below.

The lifetime of a JWT token is the expiration date asked in the form, limited to
`teknoo.east.common.bundle.jwt.max_days_to_live` days.

```yaml
#In security.yaml
security:
    providers:
        //...
        # API key user provider, the identifier is `key name:email`
        with_api_key:
            id: 'Teknoo\East\CommonBundle\Provider\ApiKeysAuthenticatedUserProvider'

    password_hashers:
        //...
        # Secrets of API keys are hashed like passwords
        Teknoo\East\CommonBundle\Object\ApiKeysAuthUser:
            algorithm: '%teknoo.east.common.bundle.password_authenticated_user_provider.default_algo%'

    firewalls:
        //...
        api_area:
            pattern: '^/api'
            stateless: true
            # Provider used to load the user of a JWT token, from its email
            provider: 'with_password'
            jwt: ~
            json_login:
                provider: 'with_api_key'
                check_path: '_teknoo_common_api_jwt_login'
                username_path: 'username'
                password_path: 'token'
                # Render login failures like other errors of the API
                failure_handler: 'lexik_jwt_authentication.handler.authentication_failure'

    access_control:
        //...
        - { path: '^/api', roles: [IS_AUTHENTICATED_FULLY] }

#In lexik_jwt_authentication.yaml
lexik_jwt_authentication:
    secret_key: '%env(resolve:JWT_SECRET_KEY)%'
    public_key: '%env(resolve:JWT_PUBLIC_KEY)%'
    pass_phrase: '%env(JWT_PASSPHRASE)%'

#In routes/common.yaml
# Web pages to manage API keys and to generate a JWT token, in a firewall with a session
api_keys_common:
    resource: '@TeknooEastCommonBundle/config/api_keys_routing.yaml'
    prefix: '/my-settings'

jwt_common:
    resource: '@TeknooEastCommonBundle/config/jwt_routing.yaml'
    prefix: '/my-settings'

# JSON API: `POST /api/v1/login`, the `check_path` of the `json_login` authenticator
jwt_api_login_common:
    resource: '@TeknooEastCommonBundle/config/jwt_api_login_routing.yaml'
    prefix: '/api/v1'

# JSON API: `POST /api/v1/jwt/create-token`, with a valid JWT token
jwt_api_common:
    resource: '@TeknooEastCommonBundle/config/jwt_api_routing.yaml'
    prefix: '/api/v1'

#In services.yaml
parameters:
    # Prefix of generated secrets, empty by default
    teknoo.east.common.bundle.api_keys.token_prefix: 'my_'
    # The key factory reads the real date, and not the date of the request (`false` by default)
    teknoo.east.common.bundle.api_keys.prefer_real_date: true
    # Maximum lifetime of a JWT token, 1 day by default
    teknoo.east.common.bundle.jwt.max_days_to_live: 30
```

The JSON templates `@TeknooEastCommon/api/Jwt/{token,form}.json.twig` are shipped by the bundle: the token is returned
as `{"meta": {"error": false}, "data": {"token": "..."}}`. HTML templates of the web pages are provided by the
application, in `templates/bundles/TeknooEastCommonBundle/User/`:

* `api_keys.html.twig`: form to create a key (`formView`, with the fields `name` and `expiresAt`) and list of keys.
  `objectInstance.token` is the secret of the key just created. Keys are available from the user, for example with
  `app.user.wrappedUser.getOneAuthData('Teknoo\\East\\Common\\Object\\ApiKeysAuth').tokens`.
* `jwt_form.html.twig`: form to generate a JWT token (`formView`, with the field `expirationDate`).
* `jwt_token.html.twig`: the generated token, in `jwtToken`.

The application must also translate these keys: `teknoo.east.common.api_keys.form.name`,
`teknoo.east.common.api_keys.form.name.regex_error`, `teknoo.east.common.api_keys.form.expiration`,
`teknoo.east.common.api_keys.error.already_exists`, `teknoo.east.common.api_keys.error.list_not_accessible` and
`teknoo.east.common.jwt.form.expiration`.

Since East Common 4.9, the key factory (`Teknoo\East\Common\Contracts\User\ApiKeyTokenFactoryInterface`) creates a
key without the form and without a signed in user, for example in a console command. It makes the key as the form
does. The caller gives the owner and a new `ApiKeyToken`, with its name and its expiration date (with its time). The
factory checks the name, completes the key, adds it to the owner, and gives it to the promise. The secret of the key
is available only in this instance, during this request. The caller must save the owner.

```php
$factory->create(
    $user,
    new ApiKeyToken(name: 'cli-key', expiresAt: new DateTimeImmutable('+30 days')),
    new Promise(
        static fn (ApiKeyToken $apiKey) => $output->writeln($apiKey->getToken()),
        static fn (#[SensitiveParameter] Throwable $error) => throw $error,
    ),
);
$userWriter->save($user);
```

With Doctrine ODM, the mapping of `ApiKeysAuth` and `ApiKeyToken` is shipped in
`infrastructures/doctrine/config/universal`, with the mapping of `User`. Since East Common 4.9, this folder also has the
mapping of `BearerTokensAuth` and `BearerToken`: the bearer tokens of a user, sent by an API client with each request.
The bearer token factory (`Teknoo\East\Common\Contracts\User\BearerTokenFactoryInterface`) creates a bearer token
without a form and without a signed in user. The caller gives the owner and a new `BearerToken`, with its name and its
expiration date. Only the SHA-256 digest of its value is persisted. The PHP-DI values
`teknoo.east.common.user.bearer_tokens.token_prefix` (empty by default) and
`teknoo.east.common.user.bearer_tokens.prefer_real_date` (`false` by default) configure it.

Since East Common 4.9, the mapping of `User` adds a unique sparse index on `authData.tokens.token_digest`, the digest
of the bearer tokens: create it with the schema manager of Doctrine ODM (`doctrine:mongodb:schema:update`). The other
documents of `authData` have no digest: the index skips them.

Authenticate each request with a bearer token
---------------------------------------------

Since East Common 4.9, an API client can also send a bearer token with each request, without a JWT token, to a
stateless firewall with the key `bearer_token`. A bearer token is a `BearerToken`, in the `BearerTokensAuth` of the
user, created by the bearer token factory. It is not an API key of the JWT flow (`ApiKeyToken`). The authenticator
reads the key in the header `Authorization: Bearer`, and in a second header when the firewall gives one. It refuses a
request without key, or with 2 different values in the 2 headers. It finds the key from its digest, with one indexed
query (`UserByBearerTokenDigestQuery`), without a slow hash and without cache: a removed key fails at the next
request. It refuses an expired key and the key of an inactive user. The user does not need a password: it is a
`BearerTokenAuthenticatedUser`. The token gets the name of the key, in its attribute `bearer_token_name`. The failure
handler of the firewall renders each failure (a Symfony `AuthenticationFailureHandlerInterface`), with the message
keys `teknoo.east.common.bearer_tokens.error.missing`, `teknoo.east.common.bearer_tokens.error.different_values` and
`teknoo.east.common.bearer_tokens.error.invalid`. No message holds the value of the key. A failure of the database is
not a wrong key: the authenticator gives an `AuthenticationServiceException`, with the error as previous, so the
failure handler can answer with another status, for example 503.

```yaml
#In security.yaml
security:
    firewalls:
        //...
        api_with_bearer_token:
            pattern: '^/api/v2'
            stateless: true
            # Required by Symfony when the application has several providers, not used by the authenticator
            provider: 'with_api_key'
            bearer_token:
                second_header: 'x-api-key'      # optional
                failure_handler: 'my_app.bearer_token_failure_handler'

#In services.yaml
parameters:
    # The authenticator reads the real date, and not the date of the request (`true` by default)
    teknoo.east.common.bundle.bearer_tokens.authenticator.prefer_real_date: true
```

Sign in with a passkey
----------------------

Since East Common 4.13, a user can register passkeys (WebAuthn) and sign in with one of them, without its email and
its password. A passkey is a `Passkey`, in the `PasskeysAuth` of the user. It is a new method: the password, the
2FA, OAuth and the recovery access do not change. The ceremonies need `web-auth/webauthn-lib` (5.3.17 or later) and
the file `infrastructures/webauthn/di.php`. Each passkey must verify the user (biometry or PIN) and be discoverable.
Only the attestation `none` is accepted. The options of a ceremony are kept in the session, usable once.

The authenticator gives a `PasskeyToken`. Scheb asks the 2FA after a passkey only when this class is in its
`security_tokens`. Message keys: `teknoo.east.common.passkeys.error.{missing,invalid,unknown_challenge,already_exists,
not_configured,unavailable}` and `teknoo.east.common.passkeys.form.name`. When `rp_id` is empty, each ceremony fails
with a 404.

```yaml
#In config/packages/east_common_di.yaml (di_bridge.definitions)
- { priority: 20, file: '%kernel.project_dir%/vendor/teknoo/east-common/infrastructures/webauthn/di.php' }

#In security.yaml
security:
    providers:
        with_passkey:
            id: 'Teknoo\East\CommonBundle\Provider\PasskeyAuthenticatedUserProvider'
    firewalls:
        main:
            # The provider of the firewall must also refresh the users signed in with a passkey (a chain)
            passkey:
                provider: 'with_passkey'
                check_path: 'app_passkey_check'     # route declared by the application, POST only
                login_path: 'app_login'
                default_target_path: 'app_home'
                enable_csrf: true                   # field `_csrf_token`, token id `authenticate`
    access_control:
        - { path: '^/account/passkey/options', roles: PUBLIC_ACCESS }

#In routes/common.yaml
passkeys_login:
    resource: '@TeknooEastCommonBundle/config/passkeys_login_routing.yaml'
    prefix: '/account'

passkeys:
    resource: '@TeknooEastCommonBundle/config/passkeys_routing.yaml'
    prefix: '/my-settings'
    defaults:
        template: '@@App/User/passkeys.html.twig'
```

```php
//In a PHP-DI file of the application
return [
    'teknoo.east.common.passkeys.rp_id' => 'example.com',  // domain of the application, empty to disable passkeys
    'teknoo.east.common.passkeys.rp_name' => 'My application',
    // Origins of the browser, `https://<rp_id>` when the list is empty
    'teknoo.east.common.passkeys.allowed_origins' => static fn (): ArrayObject => new ArrayObject([]),
    'teknoo.east.common.passkeys.timeout' => 300000,        // milliseconds, given to the browser
];
```

The bundle ships `public/js/passkey.js` (copied by `assets:install` in `public/bundles/teknooeastcommon/js/`), without
dependency. The application adds it to a set of the minifier, and writes the HTML with these attributes:

```twig
{# Sign in page #}
<form id="passkey-sign-in" method="post" action="{{ path('app_passkey_check') }}" hidden>
    <input type="hidden" name="_passkey_credential" data-teknoo-passkey-credential>
    <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
</form>
<button type="button" data-teknoo-passkey-sign-in
        data-options-url="{{ path('_teknoo_common_passkeys_login_options') }}" data-form="#passkey-sign-in"
        data-error-target="#passkey-error" data-error-message="{{ 'app.passkey.refused'|trans }}">
    Sign in with a passkey
</button>
<p id="passkey-error" hidden></p>

{# Page of the passkeys, the view has `passkeyCreationOptions` #}
{{ form_start(formView) }}
    {{ form_row(formView.name) }}
    {{ form_widget(formView.credential, {'attr': {
        'data-teknoo-passkey-register': '',
        'data-teknoo-passkey-credential': '',
        'data-options': passkeyCreationOptions,
    }}) }}
    <button type="submit">Add a passkey</button>
{{ form_end(formView) }}
```

A passkey is removed with a `POST` request to `_teknoo_common_passkeys_delete`, with the CSRF token
`teknoo_east_common_passkeys_delete` in `_token`. In the registration form, a submit button with its own
`formaction` (and `formnovalidate`) posts the form without a ceremony.

Support this project
---------------------
This project is free and will remain free. It is fully supported by commercial activities of SASU Teknoo Software
and EIRL Richard DELOGE. If you like it and help me maintain it and evolve it, don't hesitate to support me on
[Patreon](https://patreon.com/teknoo_software) or [Github](https://github.com/sponsors/TeknooSoftware).

Thanks :) Richard.

Credits
-------
EIRL Richard Déloge - <https://deloge.io> - Lead developer.
SASU Teknoo Software - <https://teknoo.software>

About Teknoo Software
---------------------
**Teknoo Software** is a PHP software editor, founded by Richard Déloge, as part of EIRL Richard Déloge.
Teknoo Software's goals : Provide to our partners and to the community a set of high quality services or software,
sharing knowledge and skills.

License
-------
East Common is licensed under the 3-Clause BSD License - see the licenses folder for details.

Installation & Requirements
---------------------------
To install this library with composer, run this command :

```sh
composer require teknoo/east-common
```
 
To start a project with Symfony :

```
symfony new your_project_name new
composer require teknoo/east-common-symfony    
```

This library requires :

    * PHP 8.1+
    * A PHP autoloader (Composer is recommended)
    * Teknoo/Immutable.
    * Teknoo/States.
    * Teknoo/Recipe.
    * Teknoo/East-Foundation.
    * Optional: Symfony 6.3+ (for administration)

News from Teknoo Common
-----------------------
This library requires PHP 8.1 or newer and it's only compatible with Symfony 6.0 or newer.

- Support Recipe 4.1.1+
- Support East Foundation 6.0.1+
- Public constant are final
- Block's types are Enums
- Direction are Enums
- Use readonly properties behaviors on Immutables
- Remove support of deprecated features removed in `Symfony 6.0` (`Salt`, `LegacyUser`)
- Use `(...)` notation instead array notation for callable
- Enable fiber support in front endpoint
- `QueryInterface` has been splitted to `QueryElementInterface` and `QueryCollectionInterface` to differentiate
  queries fetching only one element, or a scalar value, and queries for collections of objects.
- `LoaderInterface::query` method is only dedicated for `QueryCollectionInterface` queries.
- a new method `LoaderInterface::fetch` is dedicated for `QueryElementInterface` queries.

* Warning * : All legacy user are not supported from this version. User's salt are also
  not supported, all users' passwords must be converted before switching to this version.

Contribute :)
-------------
You are welcome to contribute to this project. [Fork it on Github](CONTRIBUTING.md)
