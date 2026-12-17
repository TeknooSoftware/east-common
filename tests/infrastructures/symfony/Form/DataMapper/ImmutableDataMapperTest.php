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

namespace Teknoo\Tests\East\CommonBundle\Form\DataMapper;

use ArrayIterator;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormConfigInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;
use Teknoo\East\CommonBundle\Form\DataMapper\AbstractDataMapper;
use Teknoo\East\CommonBundle\Form\DataMapper\DataReaderTrait;
use Teknoo\East\CommonBundle\Form\DataMapper\ImmutableDataMapper;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableNoConstructorTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableNullableNoDefaultTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableNullableWithDefaultTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableWithCheckedValueTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableWithGetterTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableWithHasserTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableWithIsserTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableWithNestedTestObject;
use Teknoo\Tests\East\Common\Support\Fixtures\ImmutableWithRequiredDateTestObject;
use TypeError;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(ImmutableDataMapper::class)]
#[CoversClass(AbstractDataMapper::class)]
#[CoversTrait(DataReaderTrait::class)]
class ImmutableDataMapperTest extends TestCase
{
    private function buildMapper(string $class): ImmutableDataMapper
    {
        $mapper = new ImmutableDataMapper();
        $mapper = $mapper->configure($class);

        return $mapper;
    }

    private function createFormMock(string $name): FormInterface&MockObject
    {
        $form = $this->createMock(FormInterface::class);
        $config = $this->createStub(FormConfigInterface::class);
        $config->method('getName')->willReturn($name);
        $form->method('getConfig')->willReturn($config);

        return $form;
    }

    private function createFormStub(string $name, bool $synchronized = true): FormInterface&Stub
    {
        $form = $this->createStub(FormInterface::class);
        $config = $this->createStub(FormConfigInterface::class);
        $config->method('getName')->willReturn($name);
        $form->method('getConfig')->willReturn($config);
        $form->method('isSynchronized')->willReturn($synchronized);

        return $form;
    }

    public function testSupport(): void
    {
        $mapper = new ImmutableDataMapper();
        $this->assertTrue($mapper->support(ImmutableTestObject::class));
        $this->assertFalse($mapper->support(stdClass::class));
    }

    public function testMapDataToFormsWithNullData(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);
        $form = $this->createFormMock('value');
        $form->expects($this->never())->method('setData');

        $mapper->mapDataToForms(null, new ArrayIterator(['value' => $form]));
    }

    public function testMapDataToFormsWithPublicProperty(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);
        $data = new ImmutableTestObject('hello', 42);

        $form = $this->createFormMock('value');
        $form->expects($this->once())->method('setData')->with('hello');

        $mapper->mapDataToForms($data, new ArrayIterator(['value' => $form]));
    }

    public function testMapDataToFormsWithGetter(): void
    {
        $mapper = $this->buildMapper(ImmutableWithGetterTestObject::class);
        $data = new ImmutableWithGetterTestObject('hello');

        $form = $this->createFormMock('value');
        $form->expects($this->once())->method('setData')->with('hello');

        $mapper->mapDataToForms($data, new ArrayIterator(['value' => $form]));
    }

    public function testMapDataToFormsWithHasser(): void
    {
        $mapper = $this->buildMapper(ImmutableWithHasserTestObject::class);
        $data = new ImmutableWithHasserTestObject(true);

        $form = $this->createFormMock('active');
        $form->expects($this->once())->method('setData')->with(true);

        $mapper->mapDataToForms($data, new ArrayIterator(['active' => $form]));
    }

    public function testMapDataToFormsWithIsser(): void
    {
        $mapper = $this->buildMapper(ImmutableWithIsserTestObject::class);
        $data = new ImmutableWithIsserTestObject(false);

        $form = $this->createFormMock('enabled');
        $form->expects($this->once())->method('setData')->with(false);

        $mapper->mapDataToForms($data, new ArrayIterator(['enabled' => $form]));
    }

    public function testMapFormsToDataCreatesNewInstance(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);

        $formValue = $this->createFormStub('value');
        $formValue->method('isSubmitted')->willReturn(true);
        $formValue->method('isDisabled')->willReturn(false);
        $formValue->method('getData')->willReturn('new_value');

        $formCount = $this->createFormStub('count');
        $formCount->method('isSubmitted')->willReturn(true);
        $formCount->method('isDisabled')->willReturn(false);
        $formCount->method('getData')->willReturn(99);

        $data = new ImmutableTestObject('old', 0);
        $mapper->mapFormsToData(
            new ArrayIterator(['value' => $formValue, 'count' => $formCount]),
            $data,
        );

        $this->assertInstanceOf(ImmutableTestObject::class, $data);
        $this->assertSame('new_value', $data->value);
        $this->assertSame(99, $data->count);
    }

    public function testMapFormsToDataUsesDefaultValueForMissingFields(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);

        $formValue = $this->createFormStub('value');
        $formValue->method('isSubmitted')->willReturn(true);
        $formValue->method('isDisabled')->willReturn(false);
        $formValue->method('getData')->willReturn('submitted');

        $data = new ImmutableTestObject('old', 5);
        $mapper->mapFormsToData(
            new ArrayIterator(['value' => $formValue]),
            $data,
        );

        $this->assertInstanceOf(ImmutableTestObject::class, $data);
        $this->assertSame('submitted', $data->value);
        $this->assertSame(0, $data->count);
    }

    public function testMapFormsToDataUsesNullForMissingFieldsWithoutDefault(): void
    {
        $mapper = $this->buildMapper(ImmutableNullableNoDefaultTestObject::class);

        $formValue = $this->createFormStub('value');
        $formValue->method('isSubmitted')->willReturn(true);
        $formValue->method('isDisabled')->willReturn(false);
        $formValue->method('getData')->willReturn('submitted');

        $data = new ImmutableNullableNoDefaultTestObject('old', 42);
        $mapper->mapFormsToData(
            new ArrayIterator(['value' => $formValue]),
            $data,
        );

        $this->assertInstanceOf(ImmutableNullableNoDefaultTestObject::class, $data);
        $this->assertSame('submitted', $data->value);
        $this->assertNull($data->count);
    }

    public function testMapFormsToDataSkipsDisabledForms(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);

        $formValue = $this->createFormStub('value');
        $formValue->method('isSubmitted')->willReturn(true);
        $formValue->method('isDisabled')->willReturn(false);
        $formValue->method('getData')->willReturn('submitted');

        $disabledForm = $this->createStub(FormInterface::class);
        $disabledConfig = $this->createStub(FormConfigInterface::class);
        $disabledConfig->method('getName')->willReturn('count');
        $disabledForm->method('getConfig')->willReturn($disabledConfig);
        $disabledForm->method('isSubmitted')->willReturn(true);
        $disabledForm->method('isDisabled')->willReturn(true);
        $disabledForm->method('getData')->willReturn(999);

        $data = new ImmutableTestObject('old', 5);
        $mapper->mapFormsToData(
            new ArrayIterator(['value' => $formValue, 'count' => $disabledForm]),
            $data,
        );

        $this->assertInstanceOf(ImmutableTestObject::class, $data);
        $this->assertSame('submitted', $data->value);
        $this->assertSame(0, $data->count);
    }

    public function testMapFormsToDataSkipsNotSynchronizedForms(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);

        $formValue = $this->createFormStub('value');
        $formValue->method('isSubmitted')->willReturn(true);
        $formValue->method('isDisabled')->willReturn(false);
        $formValue->method('getData')->willReturn('submitted');

        $formCount = $this->createFormStub('count', false);
        $formCount->method('isSubmitted')->willReturn(true);
        $formCount->method('isDisabled')->willReturn(false);
        $formCount->method('getData')->willReturn(null);

        $data = new ImmutableTestObject('old', 5);
        $mapper->mapFormsToData(
            new ArrayIterator(['value' => $formValue, 'count' => $formCount]),
            $data,
        );

        $this->assertInstanceOf(ImmutableTestObject::class, $data);
        $this->assertSame('submitted', $data->value);
        $this->assertSame(5, $data->count);
    }

    public function testMapFormsToDataWithNoConstructor(): void
    {
        $mapper = $this->buildMapper(ImmutableNoConstructorTestObject::class);

        $data = null;
        $mapper->mapFormsToData(new ArrayIterator(), $data);

        $this->assertInstanceOf(ImmutableNoConstructorTestObject::class, $data);
    }

    private function createNestedForm(?ImmutableWithNestedTestObject $data): FormInterface
    {
        $builder = Forms::createFormFactory()->createBuilder(
            FormType::class,
            $data,
            [
                'data_class' => ImmutableWithNestedTestObject::class,
                'empty_data' => null,
            ],
        );

        $nested = $builder->create(
            'nested',
            FormType::class,
            [
                'data_class' => ImmutableTestObject::class,
                'empty_data' => null,
            ],
        );
        $nested->add('value', TextType::class);
        $nested->add('count', IntegerType::class);
        $nested->setDataMapper($this->buildMapper(ImmutableTestObject::class));

        $builder->add('name', TextType::class);
        $builder->add('count', IntegerType::class);
        $builder->add($nested);
        $builder->setDataMapper($this->buildMapper(ImmutableWithNestedTestObject::class));

        return $builder->getForm();
    }

    public function testAPartialSubmissionKeepsTheValuesOfTheFieldsNotSubmitted(): void
    {
        $current = new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('kept', 42));

        $form = $this->createNestedForm($current);
        $form->submit(['name' => 'new'], false);

        $this->assertTrue($form->isSynchronized());
        $this->assertNotSame($current, $form->getData());
        $this->assertEquals(
            new ImmutableWithNestedTestObject('new', 5, new ImmutableTestObject('kept', 42)),
            $form->getData(),
        );
    }

    public function testAPartialSubmissionKeepsTheValuesOfANestedObject(): void
    {
        $form = $this->createNestedForm(
            new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('kept', 42)),
        );
        $form->submit(['nested' => ['count' => 43]], false);

        $this->assertEquals(
            new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('kept', 43)),
            $form->getData(),
        );
    }

    public function testAPartialSubmissionCopiesAKeptImmutableObject(): void
    {
        $nested = new ImmutableTestObject('kept', 42);

        $form = $this->createNestedForm(new ImmutableWithNestedTestObject('old', 5, $nested));
        $form->submit(['name' => 'new'], false);

        $this->assertEquals($nested, $form->getData()->nested);
        $this->assertNotSame($nested, $form->getData()->nested);
    }

    public function testAPartialSubmissionEmptiesAFieldSubmittedWithNull(): void
    {
        $form = $this->createNestedForm(
            new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('kept', 42)),
        );
        $form->submit(['name' => null], false);

        $this->assertEquals(
            new ImmutableWithNestedTestObject('', 5, new ImmutableTestObject('kept', 42)),
            $form->getData(),
        );
    }

    public function testAPartialSubmissionWithoutCurrentObjectUsesTheDefaultValues(): void
    {
        $form = $this->createNestedForm(null);
        $form->submit(['nested' => ['value' => 'new']], false);

        $this->assertEquals(
            new ImmutableWithNestedTestObject('default', 0, new ImmutableTestObject('new', 0)),
            $form->getData(),
        );
    }

    public function testACompleteSubmissionEmptiesTheFieldsNotSent(): void
    {
        $form = $this->createNestedForm(
            new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('old', 42)),
        );
        $form->submit(['count' => 6, 'nested' => ['count' => 43]]);

        $this->assertEquals(
            new ImmutableWithNestedTestObject('', 6, new ImmutableTestObject('', 43)),
            $form->getData(),
        );
    }

    public function testMapFormsToDataWithoutARequiredValue(): void
    {
        $mapper = $this->buildMapper(ImmutableWithRequiredDateTestObject::class);

        $formDate = $this->createFormStub('date');
        $formDate->method('isSubmitted')->willReturn(true);
        $formDate->method('isDisabled')->willReturn(false);
        $formDate->method('getData')->willReturn(null);

        $current = new ImmutableWithRequiredDateTestObject(new DateTimeImmutable('2026-12-17'));
        $data = $current;

        try {
            $mapper->mapFormsToData(new ArrayIterator(['date' => $formDate]), $data);
            $this->fail('The constructor can not be called without the date');
        } catch (TransformationFailedException $error) {
            $this->assertStringContainsString('"date"', $error->getMessage());
        }

        $this->assertSame($current, $data);
    }

    private function createRequiredDateForm(?ImmutableWithRequiredDateTestObject $data): FormInterface
    {
        $builder = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory()
            ->createBuilder(
                FormType::class,
                $data,
                [
                    'data_class' => ImmutableWithRequiredDateTestObject::class,
                    'empty_data' => null,
                ],
            );

        $builder->add('date', DateType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable']);
        $builder->add('count', IntegerType::class);
        $builder->setDataMapper($this->buildMapper(ImmutableWithRequiredDateTestObject::class));

        return $builder->getForm();
    }

    public function testAValueWithAWrongFormatIsAnErrorOfItsField(): void
    {
        $form = $this->createRequiredDateForm(
            new ImmutableWithRequiredDateTestObject(new DateTimeImmutable('2026-12-17')),
        );
        $form->submit(['date' => 'not a date'], false);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors(true));
        $this->assertCount(1, $form->get('date')->getErrors());
    }

    public function testARequiredValueSubmittedWithNullIsAnErrorOfTheForm(): void
    {
        $form = $this->createRequiredDateForm(
            new ImmutableWithRequiredDateTestObject(new DateTimeImmutable('2026-12-17'), 5),
        );
        $form->submit(['count' => null], false);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors(true));
        $this->assertCount(1, $form->getErrors());
    }

    public function testARequiredValueNotSubmittedWithoutCurrentObjectIsAnErrorOfTheForm(): void
    {
        $form = $this->createRequiredDateForm(null);
        $form->submit(['count' => 5], false);

        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors(true));
        $this->assertCount(1, $form->getErrors());
    }

    public function testARequiredValueWithAGoodFormatIsAccepted(): void
    {
        $form = $this->createRequiredDateForm(null);
        $form->submit(['date' => '2026-12-18', 'count' => 5], false);

        $this->assertTrue($form->isValid());
        $this->assertEquals(
            new ImmutableWithRequiredDateTestObject(new DateTimeImmutable('2026-12-18'), 5),
            $form->getData(),
        );
    }

    public function testMapFormsToDataWithAValueOfAWrongType(): void
    {
        $mapper = $this->buildMapper(ImmutableTestObject::class);

        $formCount = $this->createFormStub('count');
        $formCount->method('isSubmitted')->willReturn(true);
        $formCount->method('isDisabled')->willReturn(false);
        $formCount->method('getData')->willReturn('not a number');

        $current = new ImmutableTestObject('old', 5);
        $data = $current;

        try {
            $mapper->mapFormsToData(new ArrayIterator(['count' => $formCount]), $data);
            $this->fail('The constructor can not be called with a text in the place of an integer');
        } catch (TransformationFailedException $error) {
            $this->assertSame(400, $error->getCode());
            $this->assertInstanceOf(TypeError::class, $error->getPrevious());
        }

        $this->assertSame($current, $data);
        $this->assertSame(5, $current->count);
    }

    public function testMapFormsToDataWithAValueRefusedByTheConstructor(): void
    {
        $mapper = $this->buildMapper(ImmutableWithCheckedValueTestObject::class);

        $formValue = $this->createFormStub('value');
        $formValue->method('isSubmitted')->willReturn(true);
        $formValue->method('isDisabled')->willReturn(false);
        $formValue->method('getData')->willReturn('');

        $current = new ImmutableWithCheckedValueTestObject('old');
        $data = $current;

        try {
            $mapper->mapFormsToData(new ArrayIterator(['value' => $formValue]), $data);
            $this->fail('The constructor refuses an empty value');
        } catch (TransformationFailedException $error) {
            $this->assertSame(400, $error->getCode());
            $this->assertInstanceOf(InvalidArgumentException::class, $error->getPrevious());
        }

        $this->assertSame($current, $data);
    }

    /**
     * @param class-string $class
     */
    private function createTextForm(string $class, string $field, object $data): FormInterface
    {
        $builder = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory()
            ->createBuilder(FormType::class, $data, ['data_class' => $class, 'empty_data' => null]);

        $builder->add($field, TextType::class);
        $builder->setDataMapper($this->buildMapper($class));

        return $builder->getForm();
    }

    public function testAValueOfAWrongTypeIsAnErrorOfTheForm(): void
    {
        $form = $this->createTextForm(ImmutableTestObject::class, 'count', new ImmutableTestObject('old', 5));
        $form->submit(['count' => 'not a number']);

        $this->assertFalse($form->isSynchronized());
        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors(true));
        $this->assertSame('This value is not valid.', $form->getErrors()[0]->getMessage());
    }

    public function testAValueRefusedByTheConstructorIsAnErrorOfTheForm(): void
    {
        $form = $this->createTextForm(
            ImmutableWithCheckedValueTestObject::class,
            'value',
            new ImmutableWithCheckedValueTestObject('old'),
        );
        $form->submit(['value' => '']);

        $this->assertFalse($form->isSynchronized());
        $this->assertFalse($form->isValid());
        $this->assertCount(1, $form->getErrors(true));
        $this->assertSame('This value is not valid.', $form->getErrors()[0]->getMessage());
    }

    public function testAValueWithAWrongFormatKeepsTheValueOfTheCurrentObjectInAPartialSubmission(): void
    {
        $form = $this->createNestedForm(
            new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('kept', 42)),
        );
        $form->submit(['name' => 'new', 'count' => 'not a number'], false);

        $this->assertFalse($form->get('count')->isSynchronized());
        $this->assertEquals(
            new ImmutableWithNestedTestObject('new', 5, new ImmutableTestObject('kept', 42)),
            $form->getData(),
        );
    }

    public function testAValueWithAWrongFormatKeepsTheValueOfTheCurrentObjectInACompleteSubmission(): void
    {
        $form = $this->createNestedForm(
            new ImmutableWithNestedTestObject('old', 5, new ImmutableTestObject('old', 42)),
        );
        $form->submit(
            ['name' => 'new', 'count' => 6, 'nested' => ['value' => 'new', 'count' => 'not a number']],
        );

        $this->assertFalse($form->get('nested')->get('count')->isSynchronized());
        $this->assertEquals(
            new ImmutableWithNestedTestObject('new', 6, new ImmutableTestObject('new', 42)),
            $form->getData(),
        );
    }

    public function testAValueWithAWrongFormatWithoutCurrentObjectUsesTheDefaultValue(): void
    {
        $form = $this->createNestedForm(null);
        $form->submit(['name' => 'new', 'count' => 'not a number'], false);

        $this->assertFalse($form->get('count')->isSynchronized());
        $this->assertEquals(new ImmutableWithNestedTestObject('new', 0), $form->getData());
    }

    public function testAPartialSubmissionKeepsANullValueOfTheCurrentObject(): void
    {
        $builder = Forms::createFormFactory()->createBuilder(
            FormType::class,
            new ImmutableNullableWithDefaultTestObject(null, 5),
            ['data_class' => ImmutableNullableWithDefaultTestObject::class, 'empty_data' => null],
        );
        $builder->add('value', TextType::class);
        $builder->add('count', IntegerType::class);
        $builder->setDataMapper($this->buildMapper(ImmutableNullableWithDefaultTestObject::class));

        $form = $builder->getForm();
        $form->submit(['count' => 6], false);

        $this->assertEquals(new ImmutableNullableWithDefaultTestObject(null, 6), $form->getData());
    }

    public function testAPartialSubmissionKeepsAValueReadThroughAGetter(): void
    {
        $form = $this->createTextForm(
            ImmutableWithGetterTestObject::class,
            'value',
            new ImmutableWithGetterTestObject('kept'),
        );
        $form->submit([], false);

        $this->assertEquals(new ImmutableWithGetterTestObject('kept'), $form->getData());
    }
}
