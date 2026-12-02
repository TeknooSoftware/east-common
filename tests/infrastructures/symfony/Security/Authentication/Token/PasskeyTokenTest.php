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

namespace Teknoo\Tests\East\CommonBundle\Security\Authentication\Token;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
use Teknoo\East\CommonBundle\Security\Authentication\Token\PasskeyToken;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyToken::class)]
class PasskeyTokenTest extends TestCase
{
    public function testToken(): void
    {
        $user = $this->createStub(UserInterface::class);
        $token = new PasskeyToken($user, 'main', ['ROLE_USER']);

        $this->assertInstanceOf(PostAuthenticationToken::class, $token);
        $this->assertSame($user, $token->getUser());
        $this->assertSame('main', $token->getFirewallName());
        $this->assertSame(['ROLE_USER'], $token->getRoleNames());
    }
}
