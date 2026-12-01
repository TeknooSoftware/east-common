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

use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DateTimeImmutable;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Request as SfRequest;
use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\PasskeysAuth;
use Teknoo\East\Common\Object\User;
use Teknoo\East\CommonBundle\Object\PasskeyAuthenticatedUser;
use Teknoo\East\CommonBundle\Security\Authentication\Token\PasskeyToken;
use Teknoo\Tests\East\Common\WebAuthn\Support\VirtualAuthenticator;

use function json_decode;
use function random_bytes;

/**
 * Steps to test the passkeys of users, with a software authenticator in place of the browser.
 *
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
trait PasskeysTrait
{
    private ?VirtualAuthenticator $authenticator = null;

    private ?string $passkeyOptions = null;

    private ?string $passkeyCredential = null;

    private function getVirtualAuthenticator(): VirtualAuthenticator
    {
        if (null === $this->authenticator) {
            $this->authenticator = new VirtualAuthenticator('https://foo.com');
        }

        return $this->authenticator;
    }

    #[Given('a passkey of the user')]
    public function aPasskeyOfTheUser(): void
    {
        Assert::assertInstanceOf(User::class, $this->user);

        $authenticator = $this->getVirtualAuthenticator();
        $authenticator->setUserHandle(random_bytes(32));

        $this->user->addAuthData(
            new PasskeysAuth(
                $authenticator->getUserHandle(),
                [
                    new Passkey(
                        name: 'My phone',
                        credentialId: $authenticator->getCredentialId(),
                        publicKey: $authenticator->getPublicKey(),
                        counter: 0,
                        transports: ['internal'],
                        aaguid: '00000000-0000-0000-0000-000000000000',
                        attestationType: 'none',
                        backupEligible: true,
                        backupStatus: true,
                        uvInitialized: true,
                        createdAt: new DateTimeImmutable('2026-12-01'),
                    ),
                ],
            )
        );

        $this->getObjectRepository()->addObject(
            ['authData.passkeys.credential_id' => $authenticator->getCredentialId()],
            $this->user,
        );
    }

    #[Given('a passkey unknown by the website')]
    public function aPasskeyUnknownByTheWebsite(): void
    {
        $this->getVirtualAuthenticator()->setUserHandle(random_bytes(32));
    }

    #[Given('the passkey of the user is removed')]
    public function thePasskeyOfTheUserIsRemoved(): void
    {
        Assert::assertInstanceOf(User::class, $this->user);
        $passkeysAuth = $this->user->getOneAuthData(PasskeysAuth::class);
        Assert::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);

        $passkeysAuth->removePasskey($this->getVirtualAuthenticator()->getCredentialId());
    }

    #[Given('the authenticator does not verify the user')]
    public function theAuthenticatorDoesNotVerifyTheUser(): void
    {
        $this->getVirtualAuthenticator()->setUserVerified(false);
    }

    #[Given('the authenticator gives a wrong signature')]
    public function theAuthenticatorGivesAWrongSignature(): void
    {
        $this->getVirtualAuthenticator()->setWrongSignature(true);
    }

    #[Given('the browser is on the website :origin')]
    public function theBrowserIsOnTheWebsite(string $origin): void
    {
        $this->getVirtualAuthenticator()->setOrigin($origin);
    }

    #[When('the browser asks the options of a sign in with a passkey')]
    public function theBrowserAsksTheOptionsOfASignInWithAPasskey(): void
    {
        $this->runSymfony(
            SfRequest::create(
                uri: 'https://foo.com/user/passkey/options',
                method: 'POST',
                cookies: $this->cookies,
            )
        );

        $this->passkeyOptions = (string) $this->response->getBody();
    }

    #[Then('the browser gets the options of a sign in with a passkey')]
    public function theBrowserGetsTheOptionsOfASignInWithAPasskey(): void
    {
        Assert::assertSame(200, $this->response->getStatusCode());

        $options = json_decode((string) $this->passkeyOptions, true);
        Assert::assertIsArray($options);
        Assert::assertSame('foo.com', $options['rpId']);
        Assert::assertSame('required', $options['userVerification']);
        Assert::assertNotEmpty($options['challenge']);
        Assert::assertSame([], $options['allowCredentials'] ?? []);
    }

    private function sendPasskeyCredential(string $credential): void
    {
        $this->passkeyCredential = $credential;

        $this->runSymfony(
            SfRequest::create(
                uri: 'https://foo.com/user/passkey/check',
                method: 'POST',
                parameters: ['_passkey_credential' => $credential],
                cookies: $this->cookies,
            )
        );
    }

    #[When('the browser signs in with the passkey')]
    public function theBrowserSignsInWithThePasskey(): void
    {
        Assert::assertNotNull($this->passkeyOptions);

        $this->sendPasskeyCredential($this->getVirtualAuthenticator()->get($this->passkeyOptions));
    }

    #[When('the browser sends again the same answer of the passkey')]
    public function theBrowserSendsAgainTheSameAnswerOfThePasskey(): void
    {
        Assert::assertNotNull($this->passkeyCredential);

        $this->sendPasskeyCredential($this->passkeyCredential);
    }

    #[When('the browser signs in without the answer of the passkey')]
    public function theBrowserSignsInWithoutTheAnswerOfThePasskey(): void
    {
        $this->runSymfony(
            SfRequest::create(
                uri: 'https://foo.com/user/passkey/check',
                method: 'POST',
                parameters: [],
                cookies: $this->cookies,
            )
        );
    }

    #[Then('a passkey session must be opened')]
    public function aPasskeySessionMustBeOpened(): void
    {
        $container = $this->symfonyKernel->getContainer()->get(GetTokenStorageService::class);
        Assert::assertNotEmpty($token = $container->tokenStorage->getToken());
        Assert::assertInstanceOf(PasskeyToken::class, $token);
        Assert::assertInstanceOf(PasskeyAuthenticatedUser::class, $token->getUser());
    }

    #[Then('the counter of the passkey of the user is :counter')]
    public function theCounterOfThePasskeyOfTheUserIs(int $counter): void
    {
        Assert::assertInstanceOf(User::class, $this->user);
        $passkeysAuth = $this->user->getOneAuthData(PasskeysAuth::class);
        Assert::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);

        $passkey = $passkeysAuth->getPasskey($this->getVirtualAuthenticator()->getCredentialId());
        Assert::assertInstanceOf(Passkey::class, $passkey);
        Assert::assertSame($counter, $passkey->getCounter());
        Assert::assertNotNull($passkey->getLastUsedAt());
    }

    #[When('the browser registers the passkey :name from the page')]
    public function theBrowserRegistersThePasskeyFromThePage(string $name): void
    {
        $page = json_decode((string) $this->response->getBody(), true);
        Assert::assertIsArray($page);
        Assert::assertIsString($page['data']['creationOptions'] ?? null);

        $this->runSymfony(
            SfRequest::create(
                uri: 'https://foo.com/user/common/passkeys',
                method: 'POST',
                parameters: [
                    'passkey' => [
                        'name' => $name,
                        'credential' => $this->getVirtualAuthenticator()->create($page['data']['creationOptions']),
                    ],
                ],
                cookies: $this->cookies,
            )
        );
    }

    #[When('the browser registers the passkey :name without the answer of the authenticator')]
    public function theBrowserRegistersThePasskeyWithoutTheAnswerOfTheAuthenticator(string $name): void
    {
        $this->runSymfony(
            SfRequest::create(
                uri: 'https://foo.com/user/common/passkeys',
                method: 'POST',
                parameters: ['passkey' => ['name' => $name, 'credential' => '']],
                cookies: $this->cookies,
            )
        );
    }

    private function deletePasskey(array $parameters): void
    {
        $this->runSymfony(
            SfRequest::create(
                uri: 'https://foo.com/user/common/passkeys/delete/'
                    . $this->getVirtualAuthenticator()->getCredentialId(),
                method: 'POST',
                parameters: $parameters,
                cookies: $this->cookies,
            )
        );
    }

    #[When('the user deletes its passkey with the CSRF token :tokenId')]
    public function theUserDeletesItsPasskeyWithTheCsrfToken(string $tokenId): void
    {
        $this->deletePasskey(['_token' => $this->getCsrfTokenOfTheSession($tokenId)]);
    }

    #[When('the user deletes its passkey without CSRF token')]
    public function theUserDeletesItsPasskeyWithoutCsrfToken(): void
    {
        $this->deletePasskey([]);
    }

    #[Then('the user has the passkey :name of the authenticator')]
    public function theUserHasThePasskeyOfTheAuthenticator(string $name): void
    {
        Assert::assertInstanceOf(User::class, $this->user);
        $passkeysAuth = $this->user->getOneAuthData(PasskeysAuth::class);
        Assert::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);

        $passkey = $passkeysAuth->getPasskey($this->getVirtualAuthenticator()->getCredentialId());
        Assert::assertInstanceOf(Passkey::class, $passkey);
        Assert::assertSame($name, $passkey->getName());
        Assert::assertSame($this->getVirtualAuthenticator()->getUserHandle(), $passkeysAuth->getUserHandle());
    }

    #[Then('the user has no passkey')]
    public function theUserHasNoPasskey(): void
    {
        Assert::assertInstanceOf(User::class, $this->user);
        $passkeysAuth = $this->user->getOneAuthData(PasskeysAuth::class);

        if ($passkeysAuth instanceof PasskeysAuth) {
            Assert::assertSame([], [...$passkeysAuth->getPasskeys()]);
        }
    }

    #[Given('the counter of the authenticator is :counter')]
    public function theCounterOfTheAuthenticatorIs(int $counter): void
    {
        $this->getVirtualAuthenticator()->setCounter($counter);
    }
}
