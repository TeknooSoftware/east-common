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

namespace Teknoo\Tests\East\CommonBundle\Form\Type;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;
use Teknoo\East\Common\Object\DTO\PasskeyRegistration;
use Teknoo\East\CommonBundle\Form\Type\PasskeyType;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyType::class)]
class PasskeyTypeTest extends TestCase
{
    private function buildFormFactory(): FormFactoryInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();
    }

    public function testSubmit(): void
    {
        $registration = new PasskeyRegistration();
        $form = $this->buildFormFactory()->create(PasskeyType::class, $registration);
        $form->submit(['name' => 'My phone', 'credential' => '{"id":"foo"}']);

        $this->assertTrue($form->isSynchronized());
        $this->assertTrue($form->isValid());
        $this->assertSame('My phone', $registration->name);
        $this->assertSame('{"id":"foo"}', $registration->credential);
        $this->assertSame('{"id":"foo"}', $form->get('credential')->getViewData());
    }

    public function testSubmitWithoutValues(): void
    {
        $registration = new PasskeyRegistration();
        $form = $this->buildFormFactory()->create(PasskeyType::class, $registration);
        $form->submit(['name' => '', 'credential' => '']);

        $this->assertFalse($form->isValid());
        $this->assertSame('', $registration->name);
        $this->assertSame('', $registration->credential);
        $this->assertCount(1, $form->get('name')->getErrors());

        //Errors of a hidden field bubble to the form
        $messages = [];
        foreach ($form->getErrors() as $error) {
            $messages[] = $error->getMessage();
        }

        $this->assertSame(['teknoo.east.common.passkeys.error.missing'], $messages);
    }

    public function testSubmitWithANullCredential(): void
    {
        $registration = new PasskeyRegistration();
        $form = $this->buildFormFactory()->create(PasskeyType::class, $registration);
        $form->submit(['name' => 'My phone', 'credential' => null]);

        $this->assertSame('', $registration->credential);
    }
}
