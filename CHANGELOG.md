# Teknoo Software - Common - Change Log

## [4.14.2] - 2027-01-02
### Stable Release
#### Fixes
- `findOneBy()` of the Doctrine repositories (ODM and Common) fails with the code 404 when there is no object, as
  `find()`. The code was 0: without another error handler, the page of the error had the status 500.

## [4.14.1] - 2026-12-30
### Stable Release
#### Fixes
- Support `web-auth/webauthn-lib` 6: the registration of a passkey failed with an error 500.
- The name of the relying party is no longer sent: WebAuthn sends its id in its place. `PasskeyCeremony` loses its
  argument `relyingPartyName`, and `teknoo.east.common.passkeys.rp_name` is no longer read.

## [4.14.0] - 2026-12-20
### Stable Release
#### Evolutions
- `AbstractUser::setAdditionalRoles()` gives to a Symfony user roles that its `User` does not have. They are in
  `getRoles()`, so in the security token, and they are never saved. A recovery session keeps its temporary role only.
- `OAuth2Authenticator` gives the user of `ThirdPartyAuthenticatedUserProvider`, its new optional argument: a decoration
  of this provider applies to the users of OAuth2 too.

## [4.13.1] - 2026-12-17
### Stable Release
#### Fixes
- `ImmutableDataMapper` keeps the values of the fields that a JSON request to the API does not send: they were replaced
  by the default values of the constructor. To empty a field, an API client must now send `""` or `null`.
- With `ImmutableDataMapper`, a field with a wrong format keeps the value of the current object, as with
  `MutableDataMapper`. The object got the default value of the constructor. The form stays invalid.
- With `ImmutableDataMapper`, a missing value or a value with a wrong format that the constructor needs, and each
  exception of the constructor (for example a `TypeError`), is now an error of the form. It was an error 500.

## [4.13.0] - 2026-12-03
### Stable Release
#### Evolutions
- Passkeys (WebAuthn), as a new `AuthDataInterface`: `PasskeysAuth` and its `Passkey`. The port
  `PasskeyCeremonyInterface` runs the registration and the sign in. Its implementation needs `web-auth/webauthn-lib`
  and the optional file `infrastructures/webauthn/di.php`.
- Sign in with a passkey: key `passkey` in a firewall (options of `form_login`), provider
  `PasskeyAuthenticatedUserProvider`, route of the options in `passkeys_login_routing.yaml`. Its token is a
  `PasskeyToken`: add it to the `security_tokens` of scheb to ask the 2FA after a passkey.
- Pages of the passkeys of the current user (`passkeys_routing.yaml`): list and registration (form `PasskeyType`),
  removal with `POST` and the CSRF token `teknoo_east_common_passkeys_delete`. The application gives the template.
- `public/js/passkey.js`, the JS of the browser for the passkeys, without dependency, driven by `data-*` attributes.
- Requires Recipe 7.3.4: an exception thrown by the success callback of a promise goes to its next promise.

## [4.12.0] - 2026-12-02
### Stable Release
#### Evolutions
- The OpenAPI document describes the `data` of the answers, from the filter `east_api_*` of the template of the route
  and from `objectClass` or the loader (`@implements LoaderInterface<X>`). Requires East Foundation 9.6. A short class
  name in the PHPDoc of the loader needs `symfony/type-info`.
- The class of the object of a route gives the tag and the summary of its operations (`List Space Project`, `Edit
  Space Project`...), without option in the route.

Release assisted by claude.

## [4.11.1] - 2026-12-02
### Stable Release
#### Fixes
- The fragment of Swagger UI accepts `deepLinking: false`, for a page with a `<base>` element: Swagger UI changed the
  URL of the page into the URL of this element, and a reload opened another page.

## [4.11.0] - 2026-12-02
### Stable Release
#### Evolutions
- OpenAPI 3.1 document of the JSON API, built from the routes with `api` and their defaults, completed by the route
  option `openapi`: import `openapi_document_routing.yaml`. The JWT routes of the bundle describe their body and answer.
- The bodies of the routes with a form are described from the fields of the form, built as in the API.
- Page of Swagger UI: import `openapi_ui_routing.yaml`, or include in a page
  `@TeknooEastCommon/OpenApi/swagger-ui.fragment.html.twig`. The application serves the files of Swagger UI.

Release assisted by claude.

## [4.10.5] - 2026-11-27
### Stable Release
#### Fixes
- `ExtractOrder` refuses with a 400 every `direction` other than `ASC` or `DESC`, whatever its case. A wrong value
  answered a 500, and a non scalar value was ignored.

## [4.10.4] - 2026-11-19
### Stable Release
#### Fixes
- With Doctrine ODM, a `NotEqual` criteria is converted into `{field: {$ne: value}}`, like the other operators. It was
  converted into a top-level `{$ne: {field: value}}`, which MongoDB refuses (`FindBySlugQuery` used it).

## [4.10.3] - 2026-11-28
### Stable Release
#### Fixes
- `RenderError` gives the code of the error to the response as its HTTP status only when the HTTP standard defines it
  as an error (400 to 417, 421 to 426, 428, 429, 431, 451, 500 to 508, 511), and 500 otherwise: a code of another
  origin (a reply of a SMTP server, an error of MongoDB) made an invalid status, and a code of success or redirection
  a status that is not an error.

## [4.10.2] - 2026-11-13
### Stable Release
#### Security
- `JumpIf` and `JumpIfNot` call `expectedJumpValue` only when it is a `Closure`. Other callables (function names,
  arrays, invokable objects) are no longer called: wrap them in a closure (`$callable(...)`).

## [4.10.1] - 2026-11-10
### Stable Release
#### Fix
- Remove doctrine/common

## [4.10.0] - 2026-11-06
### Stable Release
#### Evolutions
- `LiveComponentBuilder`: a method with `#[LiveAction]` named by a Live request runs, after the recipe of its route. It
  was ignored, the default action ran instead. Any other action keeps the default action, and the action needs the
  header `X-Requested-With` and a recipe without error.

## [4.9.1] - 2026-11-03
### Stable Release
#### Fixes
- East data mappers no longer write a field whose value cannot be converted (e.g. `abc` in an integer field) to the
  object: the form is shown again with its error, instead of a `TypeError`.

## [4.9.0] - 2026-10-31
### Stable Release
#### Evolutions
- `BearerToken`, in `BearerTokensAuth`: an API key sent with each request, kept as the `SHA-256` digest of its value.
- `BearerTokenFactoryInterface` and `ApiKeyTokenFactoryInterface` create keys without a form and a signed in user.
- Firewall key `bearer_token`: a stateless authenticator of bearer tokens. Create the new index of `User.mongodb.xml`.

## [4.8.1] - 2026-10-21
### Stable Release
#### Security
- `_teknoo_common_api_keys_delete` checks the CSRF token `teknoo_east_common_api_keys_delete`, and accepts also
  `POST` requests. Links must add the token (`_token: csrf_token('teknoo_east_common_api_keys_delete')`). The step
  `CheckCsrfToken` is added to `DeleteApiKeyEndPoint`.

## [4.8.0] - 2026-10-21
### Stable Release

#### Security
- New step `CheckCsrfToken` (contract `CheckCsrfTokenInterface`), checking, with the Symfony CSRF protection, the
  token sent in the field `_token` of the body or of the query string, when the route defines the default
  `csrfTokenId`. An invalid or a missing token returns a 403 error. Routes without `csrfTokenId` (like JSON APIs
  authenticated by JWT) are not checked. The step is added to `DeleteObjectEndPoint` and `Disable2FA`.
- `_teknoo_common_admin_user_delete` and `_teknoo_common_admin_media_delete` check the CSRF token
  `teknoo_east_common_admin_delete`, and accept also `POST` requests. Links must add the token
  (`_token: csrf_token('teknoo_east_common_admin_delete')`).
- `_teknoo_common_2fa_totp_disable` and `_teknoo_common_2fa_google_disable` only accept `POST` requests and check the
  CSRF token `teknoo_east_common_2fa_disable`. Applications must replace their links by forms.
- The check can be disabled when importing routes, with the default `csrfTokenId: ~`.

#### Fixes
- `User.mongodb.xml`: remove the legacy `safe` option of the unique index on `email`, rejected by recent MongoDB
  servers.
- `User.mongodb.xml`: remove the inheritance type `COLLECTION_PER_CLASS`, deprecated by Doctrine ODM 2.17 without
  replacement (each class is already mapped to its own collection, no migration needed).
- `LiveComponentBuilder` only updates public properties writable from outside the component: private, protected,
  static, read-only, `private(set)`, `protected(set)` and virtual properties without `set` hook are ignored.
- `SearchFormLoader` merges the values updated by a Live request (`_live_body.updated`) into the form's values, to
  filter in the same request.
- `ExtractOrder` reads `order` and `direction` from the request's attributes first, then from the query parameters.
  For a Live Component's request, attributes hold the current props of the component, while East Foundation 9.4
  restores the query parameters of the page displaying it.
- `east_api_object_with_form_serialization` serializes errors when a field has errors not bubbled to the root form,
  instead of the object.
- `ApiKeysAuthType`: the HTML `pattern` of the key's name is a valid HTML pattern (`[a-z][a-z0-9_\-]{3,}`).
- `teknoo:common:minify:css` and `teknoo:common:minify:js` are named in their tags to be lazy.

#### Evolutions
- Requires `teknoo/east-foundation` 9.4.
- Requires `teknoo/bridge-phpdi-symfony` 7.2 in dev: with older releases, the PHP-DI arrays of definitions of East
  Foundation 9.3+ (like `teknoo.east.foundation.time.timer.backends`) crash the dump of the Symfony container.

## [4.7.0] - 2026-10-20
### Stable Release
#### Evolutions
- `FindSlugService::process()` and `FindBySlugQuery`: new optional parameter `$criteria`, to restrict the search of a
  free slug (e.g. to the documents of an account). It never overrides the slug, `deletedAt` and `id` filters.

## [4.6.1] - 2026-10-08
### Stable Release
#### Fixes
- `LoadCurrentUser` define also user interface key `Teknoo\East\Common\Contracts\User\UserInterface` in the workplan

## [4.6.0] - 2026-09-30
### Stable Release

#### Security
- JSON errors only export `code`, `message` and the `previous` errors (code and message): never the class, the file,
  the line or the trace of the `Throwable`.
- Messages of 5xx errors, previous errors included, are hidden in JSON responses, unless
  `teknoo.east.common.rendering.api.expose_server_error_message` is `true`.
- `Media` normalization never exports the local path or the legacy id.

#### Fixes
- `FormHandling`: a malformed JSON body returns a 400 error, instead of an invalid HTTP status.
- `PaginationQuery`: accepts arrays returned by the common Doctrine repository.
- `make test`: tests run in a separate process failed when Xdebug was not enabled in the PHP configuration.
- In the code ported from Teknoo Space:
  - `ApiKeyToken::setCreatedAt()`: the creation date was never stored for a key created from the form.
  - `ApiKeysAuthenticatedUserProvider::refreshUser()`: the user could never be reloaded, its key is now found by its
    hash.
  - Login with an API key: a request without the header `Content-Type: application/json` got
    `401 JWT Token not found`, the login route now declares the format `json`.

#### Evolutions
- JSON API rendering, ported from Teknoo Space:
  - Twig filters `east_api_object_serialization`, `east_api_collection_serialization` and
    `east_api_object_with_form_serialization`, and Twig function `east_api_form_errors` (`space_*` in Space).
    `east_api_form_errors` also returns errors of children forms, without brackets in paths (`.blocks.0.type`).
  - New Twig filter `east_api_error_serialization`.
  - Templates `@TeknooEastCommon/Error/default.json.twig`, `@TeknooEastCommon/api/AdminUser/*.json.twig` and
    `@TeknooEastCommon/api/AdminMedia/*.json.twig`.
  - `FormHandling`: the `publish` key is also read from JSON bodies.
  - `Media` implements `NormalizableInterface` (groups `default`, `api`, `crud` and `digest`).
- API keys and JWT tokens, ported from Teknoo Space, to authenticate API clients without the user's password:
  - Objects `ApiKeysAuth` and `ApiKeyToken`, with their Doctrine ODM mapping, and DTO `JWTConfiguration`.
  - Symfony user `ApiKeysAuthUser` and provider `ApiKeysAuthenticatedUserProvider` (identifier `key name:email`), for
    a `json_login` authenticator.
  - Forms `ApiKeysAuthType` and `JWTConfigurationType`.
  - Steps `RemoveApiKey`, `LoadCurrentUser` and `JwtCreateToken`.
  - Plans `ManageApiKeysEndPoint`, `DeleteApiKeyEndPoint`, `CreateJwtTokenEndPoint` and
    `CreateJwtTokenFromFormEndPoint`, with the endpoints `teknoo.east.common.endpoint.api_keys.*` and
    `teknoo.east.common.endpoint.jwt.*`.
  - Routes `api_keys_routing.yaml`, `jwt_routing.yaml`, `jwt_api_login_routing.yaml` and `jwt_api_routing.yaml`.
  - Templates `@TeknooEastCommon/api/Jwt/{token,form}.json.twig`.
  - Parameters `teknoo.east.common.bundle.api_keys.token_prefix` and `teknoo.east.common.bundle.jwt.max_days_to_live`.
- Authentication failures of lexik/jwt-authentication-bundle (login refused, JWT token not found, invalid or expired)
  are rendered like other JSON errors (`meta` and `data`), by `ApiAuthenticationFailureListener`.
- Common Doctrine repositories: the notice about `$hydrate` is not raised when the constant `TEKNOO_EAST_IN_TEST_MODE`
  is defined and enabled.
- Behat tests of JSON APIs, API keys and JWT tokens.
- Requires `teknoo/east-foundation` 9.2.4.
- New optional dependencies: `symfony/serializer`, `symfony/twig-bundle` 7.3+ and `lexik/jwt-authentication-bundle`
  3.2+.

#### Docs
- README: new sections "Render JSON API responses" and "Authenticate API clients with API keys and JWT tokens".

## [4.5.1] - 2026-07-31
### Stable Release
- Fix issues with BC in Symfony Form 8.1

## [4.5.0] - 2026-05-17
### Stable Release
- New `Teknoo\East\Common\Doctrine\IdGenerator\UuidV7Generator` (`infrastructures/doctrine/IdGenerator/`),
  a Doctrine ODM `IdGenerator` returning RFC 4122 UUID v7 strings (time-ordered) via `Symfony\Component\Uid\Uuid::v7()`.
- Doctrine ODM `User` mapping (`infrastructures/doctrine/config/universal/User.mongodb.xml`) switched from
  built-in `strategy="UUID"` (v4) to `strategy="CUSTOM"` referencing `UuidV7Generator`.
- Backward compatible with `User` documents already persisted with previous UUID versions: existing ids
  keep loading unchanged (the generator only runs when a new document has no id).
- New optional dependency: `symfony/uid` (declared in `require-dev` and listed under `suggest`;
  applications using the shipped Doctrine ODM mapping must add it to their own `require`).

## [4.4.1] - 2026-04-14
### Stable Release
- Support of Symfony UX 3

## [4.4.0] - 2026-03-31
### Stable Release
- Create `EastDataMapper` with `ImmutableDataMapper`, `VisitableDataMapper` and `MutableDataMapper` to implement easily
  Symfony form with East Objects, immutable, or visitable, without recreate a custom datamapper.
- `EastDataMapper` will select automatically the good mapper to create a new immutable object for Immutable, use
 `visit` for Visitable object, or fallback to public property direct access, or getter/setter/hasser.
- Warning, `EastDataMapper` can not manage specific mapping, like for sensitive password form, but, new DataMapper can be
  passed to `EastDataMapper` if they are tagged with `teknoo.east.common.form.data-mapper`. You can define a `priority`
  to your tag to be called before provided DataMapper.
  - `ImmutableDataMapper` and `VisitableDataMapper` have respectively the priority `5` and `4`.
  - `MutableDataMapper` has the priority set to `0`.

## [4.3.0] - 2026-03-28
### Stable Release
- Migrate to `Tekno East Foundation` 9.2 
- Migrate to `AutoTrait`

## [4.2.3] - 2026-03-13
### Stable Release
- Fix `FormHandling` with Form submitted in Live requests
- Fix `SearchFormLoader` with Form submitted in Live requests

## [4.2.2] - 2026-03-10
### Stable Release
- Fix FormHandling with Non Form submitted Live requests

## [4.2.1] - 2026-03-09
### Stable Release
- Fix RenderForm to support live components too.

## [4.2.0] - 2026-03-04
### Stable Release
- Support Symfony UX Live Component to hook Live Component rendering with East Recipe, prepare and inject component 
  into Symfony requests and allow Symfony UX to render it.

## [4.1.5] - 2026-02-28
### Stable Release
- Fix wrong parameter reference to Space instead East for : 
   `teknoo.east.common.recovery_access.notification.subject` instead
   `teknoo.space.common.recovery_access.notification.subject`

## [4.1.4] - 2026-02-15
### Stable Release
- Fix bug with PHP 8.5 in tests

## [4.1.3] - 2026-02-08
### Stable Release
- Fix BC Break introduced into PHPUnit 13.0.1

## [4.1.2] - 2025-12-22
### Stable Release
- Migrate in Symfony Bundle config files from Resources/config to config.
- Fix methods signatures about Dependency Injection in Symfony Bundle

## [4.1.1] - 2025-12-14
### Stable Release
- Fix bc break introduced into patch of phpstan and phpunit
- Support PHPStan 2.1.33+
- Support PHPUnit 12.5.1+

## [4.1.0] - 2025-11-07
### Stable Release
- Use Teknoo Stage 7.1 and Recipe 7.2

## [4.0.3] - 2025-10-21
### Stable Release
- Fix User.mongodb.xml issues

## [4.0.2] - 2025-10-20
### Stable Release
- Fix TOTPAuth.mongodb.xml issues and some other comment in mapping files

## [4.0.1] - 2025-09-11
### Stable Release
- Fix PHPStan issues

## [4.0.0] - 2025-08-13
### Stable Release
- Drop support of PHP 8.3
- Requires PHP 8.4
- Support Symfony 6.4.24+ or 7.3+
- Update to Teknoo States 7
- Update to Teknoo Recipe 7
- Update to Teknoo East Foundation 9
- Update to PHPStan 2
- Remove deprecated feature `Cookbook`, use `Plan` instead
- Remove deprecated `DatesService`, use `Foundation\DatesService` instead
- Fix some bugs and QA issues
- Switch license from MIT to 3-Clause BSD

## [3.5.4] - 2025-06-17
### Stable Release
- Fix issue with last phpunit updates.

## [3.5.3] - 2025-05-19
### Stable Release
- Add container parameter `teknoo.east.common.rendering.clean_html.configuration` to allow edit 
 for a project the default tidy configuration

## [3.5.2] - 2025-04-15
### Stable Release
- Fix issue in test with PHP 8.4

## [3.5.1] - 2025-04-14
### Stable Release
- Add support of `count` and `distinctBy` on doctrine common repository 

## [3.5.0] - 2025-04-10
### Stable Release
- Support Doctrine Filter
  - Filters are managed by an `ConfigurationHelper` dedicated by Doctrine implmentation automatically created by the DI 
  - Add `SoftDeletableFilter` to automatically add criteria `'deleted_at'=null` in MongoDB queries
  
## [3.4.0] - 2025-04-09
### Stable Release
- Drop Support of PHP 8.2
- Drop Support of Doctrine Persistence 3
- Fix bug in compliance with Doctrine Persistence 4

## [3.3.0] - 2025-04-08
### Stable Release
- Add `FormManagerAwareInterface` to inject manager to Form in FormOptions
- Fix Typo in `FormApiAwareInterface`

## [3.2.0] - 2025-04-04
### Stable Release
- Add `distinctBy` method to repository to fetch distinct field value or subfield value for a set of 
criteria.
- This method, like `count` is not available on CommonRepository.
- `RenderForm` step add `Last-Modified` header for compliant object.

## [3.1.0] - 2025-03-25
### Stable Release
- Add queries expression to compare values : 
  - `Greater` (greater or equal) 
  - `Lower` (lower or equal) 
  - `StrictlyGreater` 
  - `StrictlyLower`
- Improve queries executions to allow multiple criteria per fields

## [3.0.8] - 2025-03-08
### Stable Release
- Improve UserType options checks

## [3.0.7] - 2025-02-07
### Stable Release
- Update dev lib requirements
  - Require Symfony libraries 6.4 or 7.2
  - Update to PHPUnit 12
- Drop support of PHP 8.2
  - The library stay usable with PHP 8.2, without any waranties and tests
  - In the next major release, Support of PHP 8.2 will be dropped
- Fix deprecation about PHP 8.4 in tests

## [3.0.6] - 2025-01-30
### Stable Release
- Remove `ProxyDetector`
- If Doctrine ODM, requires `Doctrine ODM Bundle 5.2`

## [3.0.5] - 2025-01-25
### Stable Release
- Update to support Doctrine ODM 2.10 and ODM Bundle 5.1
 
## [3.0.4] - 2024-12-16
### Stable Release
- SaveObject step will no replace the workplan's ingredient `parameters`, but just update it.
 
## [3.0.3] - 2024-11-29
### Stable Release
- Add exception on User::getUserIdentifier when email is empty
- Add non-empty-string on getUserIdentifier
- Support to Symfony 7.2

## [3.0.2] - 2024-11-20
### Stable Release
- `Teknoo\East\CommonBundle\Command\CreateUserCommand` use constant to return code instead of int value.

## [3.0.1] - 2024-11-06
### Stable Release
- Add some missing images types to `FileType` and `ReturnFile`

## [3.0.0] - 2024-11-01
### Stable Release
- Migrate to `Teknoo Recipe` 6.
- Rename `Cookbook` to `Plan`.
  - Old classes and interfaces are deprecated.
- Migrate to `EditablePlan` all previous `Cookbook` / `Plan`.
- Migrate the decoration about the East Foundation Plan to register the `LocaleMiddleware` 
  and `InitParametersBag`.
- The parameter `teknoo.east.common.plan.default_error_template` replace 
  `teknoo.east.common.cookbook.default_error_template`

## [2.13.0] - 2024-10-28
### Stable Release
- Fix wrong file type passed to JS Source Loader to minify javascripts
- Add `SourceLoader` extension module to allow app extension to complete set of assets

## [2.12.6] - 2024-10-14
### Stable Release
- Update requirement libraries
- Use `random_bytes` instead of `uniqid`

## [2.12.5] - 2024-10-07
### Stable Release
- Update dev lib requirements (issue with covering from PHP 11.4)

## [2.12.4] - 2024-08-30
### Stable Release
- API Response are trimed in `TemplateTrait`

## [2.12.3] - 2024-06-14
### Stable Release
- Remove Composer unused
- Switch to PHPUnit 11

## [2.12.2] - 2024-06-03
### Stable Release
- Remove useless dependency to `symfony/templating`

## [2.12.1] - 2024-05-31
### Stable Release
- Fix deprecated : replace `Symfony\Component\HttpKernel\DependencyInjection\Extension`
        by `Symfony\Component\DependencyInjection\Extension\Extension`

## [2.12.0] - 2024-05-17
### Stable Release
- Add methods `openBatch` and `closeBatch` to DBSource managers to create batch of writing operation, like transaction,
  but reading operations are not impacted, it's not a transaction. (This will come soon).

## [2.11.0] - 2024-05-07
### Stable Release
- Drop support of PHP 8.1
- Add sensitive parameter attribute on methods catching throwable to prevent leak.

## [2.10.1] - 2024-04-09
### Stable Release
- `RenderForm` step will set the response statut to 400 when the form is invalid and in api mode.

## [2.10.0] - 2024-04-02
### Stable Release
- `JumpIf` and `JumpIfNot` support a callable for `$expectedJumpValue`.
  - If a callable is passed, it must return a boolean and accepts the `$testValue` as parameter.

## [2.9.3] - 2024-03-22
### Stable Release
- Fix support of last PHPStan 1.10.64
- Use State 6.2

## [2.9.2] - 2024-03-13
### Stable Release
- Use Recipe 5+
- Improve `RecoveringAccessUserProvider` to use new `Promise` feature

## [2.9.1] - 2024-02-26
### Stable Release
- Fix typo `preferRealDate` instead of `prefereRealDate`

## [2.9.0] - 2024-02-25
### Stable Release
- Add steps `StartLoopingOn` and `EndLooping` to perform easily looping on a collection in a recipe
  - The collection must be passed at runtime in `StartLoopingOn`.
      (you can map your ingredient to the parameter `collection`)
    - At each call, the `StartLoopingOn` will put in the workplan the current value of the collection
      - If the value is an object, the workplan's key will be automatically defined from the object class
      - You can set the key value during the construction of `StartLoopingOn`. It is mandatory for non objects values
  - The step's name of the end of the loop must be defined at the construction in the `StartLoopingOn` instance.
  - The step's name of the start loop must be also be defined at the construction of the `EndLooping` instance.
  - The "loop" (aka the `StartLoopingOn` instance) is also injected in the workplan at each loop
- Add `VisitableTrait` to implement easily `VisitableInterface`
- Update `VisitableInterface` to accept direclty the property name and the callable as second argument without use 
  an array

## [2.8.0] - 2024-02-13
### Stable Release
- Remove `formOptions` as empty value in Symfony's routes (useless since 2.7.1)
- Add Symfony contract `FormApiAwareInterface` dedicated for form usable in a Web context and API context
  - A form with this contract MUST accept the option `api`, (must add in `defaults`)
  - If a the form implements this interface, the step `FormHandling` will also injected the ingredient `$api` in the
    form options  
- `UserType` is splitted into `UserType` and `ApiUserType`, the first extends the second and implements `FormApiAware`.
  - Password are manageable only with `UserType`

## [2.7.3] - 2024-02-12
### Stable Release
- Add User's export feature
- Add User' Type support API

## [2.7.2] - 2024-02-11
### Stable Release
- Fix `FormHandling` step with a GET request but it has a `Content-Type` to json. 
  (According to standard, a GET request has no Content-Type, it's just to prevent)

## [2.7.1] - 2024-02-10
### Stable Release
- `formOptions` ingredient in now not mandatory in cookbooks.
- Require `Recipe` 4.6.1+

## [2.7.0] - 2024-01-31
### Stable Release
- Common `DatesService` is deprecated, use Foundation's `DatesService` instead
- Common's components use Foundation's `DatesService`
- In `JumpIf`, if the $testValue is `Stringable`, the value will be automatically cast to string
- Add `JumpIfNot` to Jump to a step if a condition is not valid (contrary to `JumpIf`)
- Add `EmailValue` class as ValueObject compliant with `ObjectInterface`
- Add RecoveryAccess as AuthData for User
- Add Plan interface `PrepareRecoveryAccessEndPointInterface` and `PrepareRecoveryAccessEndPoint` to create
  and send a link to allow an user to recover its access.
  - Add Steps `FindUserByEmail`, `PrepareRecoveryAccess`, and `RemoveRecoveryAccess` for this last cookbook.
- Add `NotifyUserABoutRecoveryAccessInterface` to implement in a step locked in framework to send the notification
  - `RecoveryAccessNotification` is the default implementation of this interface in Symfony
- Add `UserWithRecoveryAccess` and `RecoveringAccessUserProvider` to support this new feature with Symfony Passwordless
  link (with LoginLink feature and Symfony Notifier)
- This provider supports also TOTP.
- Add `EmailFormType` in Symfony's Form to create a form to prompt an email.

## [2.6.6] - 2024-01-16
### Stable Release
- Support Doctrine Mongo ODM Bundle 5.x

## [2.6.5] - 2024-01-11
### Stable Release
- Fix issue in cascadin exprresion conversion 

## [2.6.4] - 2023-12-19
### Stable Release
- Fix 2FA authentication with third party

## [2.6.3] - 2023-12-04
### Stable Release
- Support Symfony 7+

## [2.6.2] - 2023-12-01
### Stable Release
- Update dev lib requirements
- Support Symfony 6.4+ (7+ comming soon)

## [2.6.1] - 2023-11-30
### Stable Release
- Update dev lib requirements
- Support Symfony 6.4+ (7+ comming soon)

## [2.6.0] - 2023-11-26
### Stable Release
- Add regex supper in queries' criteria.
  - Support $regex in MongoDB's queries

## [2.5.1] - 2023-11-24
### Stable Release
- Support of Doctrine ODM 2.6.1+

## [2.5.0] - 2023-11-16
### Stable Release
Add cleaning html feature available for all rendered html template
To enable this behavior, set in the route attributes, the attribute `cleanHtml` to true
Or set the parameter `teknoo.east.common.rendering.clean_html` to true in the DI.
The behavior is available only on environment with the ext tidy enabled (else the output is directly returned).

## [2.4.0] - 2023-11-09
### Stable Release
- JS and CSS Minifier features from specific HTTP endpoint without webpack
  - Use `league/flysystem` to perform I/O operations
  - Use `matthiasmullie/minify` to perform minifing operations
  - The cookbook implements the interface `Teknoo\East\Common\Contracts\Recipe\Plan\MinifierEndPointInterface`
  - Routes available in `infrastructures/symfony/Resources/config/assets_routing.yaml`
  - Compiled file can be versioned by using `_teknoo_common_minifier_css_version`
    and `_teknoo_common_minifier_js_version`.
  - By default, a compiled file is not overwritten but this behavior can be disabled by set the parameter
    `teknoo.east.common.assets.no_overwrite` to false
  - With Symfony, command `teknoo:common:minify:css` and `teknoo:common:minify:js` can be used.
    - The cookbook implements the interface `Teknoo\East\Common\Contracts\Recipe\Plan\MinifierCommandInterface`

## [2.4.0-beta2] - 2023-11-09
### Stable Release
- JS and CSS Minifier features from specific HTTP endpoint without webpack
  - Use `league/flysystem` to perform I/O operations
  - Use `matthiasmullie/minify` to perform minifing operations
  - The cookbook implements the interface `Teknoo\East\Common\Contracts\Recipe\Plan\MinifierEndPointInterface`
  - Routes available in `infrastructures/symfony/Resources/config/assets_routing.yaml`
  - Compiled file can be versioned by using `_teknoo_common_minifier_css_version` 
    and `_teknoo_common_minifier_js_version`.
  - By default, a compiled file is not overwritten but this behavior can be disabled by set the parameter 
    `teknoo.east.common.assets.no_overwrite` to false
  - With Symfony, command `teknoo:common:minify:css` and `teknoo:common:minify:js` can be used.
    - The cookbook implements the interface `Teknoo\East\Common\Contracts\Recipe\Plan\MinifierCommandInterface`
  
## [2.4.0-beta1] - 2023-11-05
### Stable Release
- JS and CSS Minifier features from specific HTTP endpoint without webpack
  - Use `league/flysystem` to perform I/O operations
  - Use `matthiasmullie/minify` to perform minifing operations
- To do :
  - Support version of minified assets compiled
  - Add CLI command to compile offline
  - Support of noOverwrite

## [2.3.2] - 2023-10-06
### Stable Release
- Fix issues with `PHPUnit 10.4+`

## [2.3.1] - 2023-10-05
### Stable Release
- Fix `ThirdPartyAuthenticatedUserProvider` to be used with TOTP

## [2.3.0] - 2023-08-29
### Stable Release
- Add `Stop` special step to stop the execution of a recipe.

## [2.2.0] - 2023-08-15
### Stable Release
- `Render`, `RenderError`, `RenderList`, `RenderForm`, and `TemplateTrait` support api json and return 
 the content type `application/json` when api is at json

## [2.1.0] - 2023-08-15
### Stable Release
- Update DeleteObjectEndPoint to support operations from API.
  - Add `api` option in route `_defaults` or request attribute to disable redirection and render a template
    defined in the option `template`.
- Add `JumIf` step to implement a conditional jump according to a presence or an ingredient/variable in the workplan, 
  or according to the value of this ingredient.
- Support API call in Symfony Form's recipe step, to disable CSRF protection
  - This query can be pushed in GET, POST or PUT, with `application/x-www-form-urlencoded`, `multipart/form-data` 
    or `application/json`

## [2.0.1] - 2023-08-06
### Stable Release
- Reorder options in Symfony Routes

## [2.0.0] - 2023-07-13
### Stable Release
- Support PHP-DI 7.0+
- Support Laminas Diactoros 3.0+

## [2.0.0-beta1] - 2023-07-12
### Beta Release
- Support PHP-DI 7.0+
- Support Laminas Diactoros 3.0+

## [1.9.6] - 2023-06-27
### Stable Release
- Fix PSR4 issue with MediaTest file. (Tests can be reused in others libaries)

## [1.9.5] - 2023-06-07
### Stable Release
- Update Teknoo libs
- Require Symfony 6.3 or newer

## [1.9.4] - 2023-05-15
### Stable Release
- Update dev lib requirements
- Update copyrights

## [1.9.3] - 2023-05-05
### Stable Release
- savedObject var is also set for created object and not only for updated object

## [1.9.2] - 2023-04-16
### Stable Release
- Update dev lib requirements
- Support PHPUnit 10.1+
- Migrate phpunit.xml

## [1.9.1] - 2023-04-11
### Stable Release
- Allow psr/http-message 2

## [1.9.0] - 2023-03-20
### Stable Release
- Migrate Website Media into Common namespace
- Migrate Website LocalMiddleware into Common namespace

## [1.8.2] - 2023-03-12
### Stable Release
- Q/A

## [1.8.1] - 2023-03-08
### Stable Release
- When an object is saved entry `objectSaved` is set a true into workplan and view

## [1.8.0] - 2023-03-03
### Stable Release
- Add `LazyLoadableCollection` to create lazy collection from Common Queries.
- Add `EmptyObject`.

## [1.7.1] - 2023-03-03
### Stable Release
- Fix deprecated in Doctrine ODM

## [1.7.0] - 2023-02-28
### Stable Release
- Support 2FA with TOTP (like Google Authenticator) credentials in common namespace
  - Add `TOTPAuth` class as `AuthDataInterface`
  - Add `getOneAuthData` to return a specific instance of `AuthData`
  - Fix bug to allow one instance of `AuthData` type per user
- Support official 2FA Bundle provided by Sheb for Symfony
- Update Users providers in Symfony Bundle to return user with `UserWithTOTPAuthInterface`
  and sheb's interfaces, and use its bundle out of the box without any adaptation for this bundle.
- Add, in Symfony bundle, endpoints and step to enable or disable TOTP and QRCode generation : 
  - Plan `Enable2FA`
  - Plan `Disable2FA`
  - Plan `GenerateQRCode`
  - Step `EnableTOTP`
  - Step `DisableTOTP`
  - Step`GenerateQRCodeTextFORTOTP`
  - Step interface `BuildQrCodeInterface` to implement response with image from QRCode.
  - Step `ValidateTOTP`
- Add routing file `2fa_routing.yaml`.

## [1.6.2] - 2023-02-11
### Stable Release
- Remove phpcpd and upgrade phpunit.xml

## [1.6.1] - 2023-02-03
### Stable Release
- Update dev libs to support PHPUnit 10 and remove unused phploc

## [1.6.0] - 2023-01-22
### Stable Release
- Support East Foundation 6.2
- `DatesService` reuse Foundation's Dates Service 

## [1.5.0] - 2022-12-16
### Stable Release
- Some QA fixes
- Drop support of Symfony 6.0 and Doctrine 2.x, supports SF 6.1+ and Doctrine 3+

## [1.4.7] - 2022-12-13
### Stable Release
- Add `OriginalRecipeInterface::class . ':CRUD'` in DI to allow custom Recipe for CRUD
- Add `OriginalRecipeInterface::class . ':Static'` in DI to allow custom Recipe for Static

## [1.4.6] - 2022-11-25
### Stable Release
- `FormHandlingInterface` step is recalled in `EditObjectEndPoint` before re-rendering form when the form has been
  successfully saved.

## [1.4.5] - 2022-11-25
### Stable Release
- Update symfony configuration for behat
- Migrate Behat's bootstrap into tests directory
- Add strict_types=1 to all tests

## [1.4.4] - 2022-10-29
### Stable Release
- Fix PSR4 error in Test namespace

## [1.4.3] - 2022-10-14
### Stable Release
- Support Recipe 4.2+

## [1.4.2] - 2022-09-18
### Stable Release
- Add `VisitableInterface` to expose indirectly internal values / attributes to an method.

## [1.4.1] - 2022-08-27
### Stable Release
- Use `getSingleResult` instead of `execute` for single result 

## [1.4.0] - 2022-08-26
### Stable Release
- Add `$hydrate` arguments to auto load all persisted objects linked to fetched main object, from the name of the 
  relation in the main object. (Not available with the common doctrine implementation)
- Implement the previous behavior on Doctrine ODM thanks to [Doctrine priming reference](https://www.doctrine-project.org/projects/doctrine-mongodb-odm/en/2.3/reference/priming-references.html) feature.

## [1.3.0] - 2022-08-14
### Stable Release
- Add parameter `$preferRealDateOnUpdate` to method `WriterInterface::save()` to pass the real date instead of the 
  date in cache when a `TimestampableInterface` instance is passed.
- Add property `PersistTrait::$preferRealDateOnUpdate` to set the default behavior for a writer about date to pass
  to a `TimestampableInterface` instance.

## [1.2.6] - 2022-08-06
### Stable Release
- Fix composer 

## [1.2.5] - 2022-08-01
### Stable Release
- Fix DatesService, update internal date instance when the real date is claimed in `passMeTheDate`

## [1.2.4] - 2022-06-18
### Stable Release
- Improve exception message and code in steps
- Set exception's code when they are throwed

## [1.2.3] - 2022-06-17
### Stable Release
- Clean code and test thanks to Rector
- Update libs requirements

## [1.2.2] - 2022-05-28
### Stable Release
- Promise simplification in PaginationQuery

## [1.2.1] - 2022-05-16
### Stable Release
- Fix admin list route

## [1.2.0] - 2022-05-15
### Stable Release
- Add `NotIn` query expression
- Add `BatchManipulationManagerInterface` contract, extending `ManagerInterface` to define manager able to perform 
  batch data manipulations.
- Add `BatchManipulationManager` (in `Doctrine\ODM`) implementing `BatchManipulationManagerInterface` with fallback to
 `Manager` (in `Doctrine\Common`) for individual persisting operations.
- Add `UpdatingQueryInterface` contract to perform batch object updates.
- Add `DeletingQueryInterface` contract to perform batch object deletes.
- Add `QueryExecutorInterface` contract to translate previous queries (update and delete) to the Data layer query in 
  adapter.
- Add `QueryExecutor` in (`Doctrine\ODM`) to transform east query to Doctrine ODM query.

## [1.1.0] - 2022-04-20
### Stable Release
- All cookbooks provided by Common accepts a new argument in constructorm called `defaultErrorTemplate` to set in the
  initial workplan the `errorTemplate` ingredient to avoid to set for each use.
- This variable can be set in the DI via the special key `teknoo.east.common.cookbook.default_error_template`
- `ListObjectEndPoint` accepts `$loadListObjectWiths` in constructor to define mapping for `LoadListObjects` step.
- `EditObjectEndPoint` accepts `$loadObjectWiths` in constructor to define mapping for `LoadObject` step.
- `DeleteObjectEndPoint` accepts `$loadObjectWiths` in constructor to define mapping for `LoadObject` step.
- `CreateObjectEndPoint` accepts `$createObjectWiths` in constructor to define mapping for `CreateObject` step.

## [1.0.4] - 2022-04-19
### Stable Release
- `SlugPreparation` is not mandatory for cookbooks `CreateObjectEndPoint` and `EditObjectEndPoint`

## [1.0.3] - 2022-04-17
### Stable Release
- Rename `.yml` files to `.yaml`

## [1.0.2] - 2022-04-11
### Stable Release
- Fix `Common\RepositoryTrait::$repository` definition
- Upgrade dev libs requirements

## [1.0.1] - 2022-04-10
### Stable Release
- Fix `UserType` form to be use as subform *(missed `data_class`) option. 

## [1.0.0] - 2022-04-08
### Stable Release
- Fork from `East Website 7.0.3`
- Remove all CMS features (`Content`, `Item`, `Media`, `Type`)
- Remove all Doctrine translation extension
- Rename `Teknoo\East\Common` to `Teknoo\East\Common`
- Migrate all interfaces in `Teknoo\East\Common` to `Teknoo\East\Common\Contracts`

## [1.0.0-beta2] - 2022-04-08
### Stable Release
- Migrate all interfaces in `Teknoo\East\Common` to `Teknoo\East\Common\Contracts`

## [1.0.0-beta1] - 2022-04-08
### Stable Release
- Fork from `East Website 7.0.3`
- Remove all CMS features (`Content`, `Item`, `Media`, `Type`)
- Remove all Doctrine translation extension
- Rename `Teknoo\East\Common` to `Teknoo\East\Common`
- Migrate all interfaces in `Teknoo\East\Common` to `Teknoo\East\Common\Contracts`
