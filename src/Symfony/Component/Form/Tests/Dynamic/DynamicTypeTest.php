<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\Form\Tests\Dynamic;

use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Dynamic\DynamicType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryBuilder;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DynamicTypeTest extends TestCase
{
    public function testDependenciesAreRequired()
    {
        $this->expectException(MissingOptionsException::class);

        Forms::createFormFactory()->createBuilder()->add('foo', DynamicType::class);
    }

    public function testOnlyTheDynamicOptionsExist()
    {
        $this->expectException(UndefinedOptionsException::class);

        Forms::createFormFactory()->createBuilder()->add('foo', DynamicType::class, ['dependencies' => 'bar', 'label' => 'Foo']);
    }

    public function testDependenciesAreNormalized()
    {
        $builder = Forms::createFormFactory()->createNamedBuilder('foo', DynamicType::class, null, ['dependencies' => 'bar']);

        $this->assertSame(['bar'], $builder->getOption('dependencies'));
    }

    public function testDefaultOptions()
    {
        $builder = Forms::createFormFactory()->createNamedBuilder('foo', DynamicType::class, null, ['dependencies' => ['bar']]);

        $this->assertTrue($builder->getOption('condition'));
        $this->assertNull($builder->getOption('type'));
        $this->assertSame([], $builder->getOption('options'));
    }

    public function testInvalidEnabledOption()
    {
        $this->expectException(InvalidOptionsException::class);

        Forms::createFormFactory()->createNamedBuilder('foo', DynamicType::class, null, ['dependencies' => 'bar', 'condition' => 42]);
    }

    public function testTypeHasNoParent()
    {
        $this->assertNull((new DynamicType())->getParent());
    }

    public function testFieldIsAlwaysAddedByDefault()
    {
        $form = $this->createForm(['type' => TextType::class]);

        $this->assertTrue($form->has('details'));
        $this->assertInstanceOf(TextType::class, $form->get('details')->getConfig()->getType()->getInnerType());
    }

    public function testEnabledAsBoolean()
    {
        $this->assertFalse($this->createForm(['type' => TextType::class, 'condition' => false])->has('details'));
    }

    public function testEnabledAsCallableReceivesTheDependenciesData()
    {
        $received = null;
        $form = $this->createForm([
            'type' => TextType::class,
            'condition' => static function (?string $type) use (&$received): bool {
                $received = $type;

                return 'other' === $type;
            },
        ], ['type' => 'other']);

        $this->assertSame('other', $received);
        $this->assertTrue($form->has('details'));

        $form->submit(['type' => 'foo']);
        $this->assertSame('foo', $received);
        $this->assertFalse($form->has('details'));
    }

    public function testEnabledAsExpression()
    {
        $form = $this->createForm([
            'type' => TextType::class,
            'condition' => new Expression('type == "other"'),
        ], ['type' => 'other']);

        $this->assertTrue($form->has('details'));

        $form->submit(['type' => 'foo']);
        $this->assertFalse($form->has('details'));
    }

    public function testEnabledAsExpressionString()
    {
        $form = $this->createForm([
            'type' => TextType::class,
            'condition' => 'type == "other"',
        ], ['type' => 'other']);

        $this->assertTrue($form->has('details'));

        $form->submit(['type' => 'foo']);
        $this->assertFalse($form->has('details'));
    }

    public function testTypeAsCallable()
    {
        $form = $this->createForm([
            'type' => static fn (?string $type): string => 'other' === $type ? TextareaType::class : TextType::class,
        ], ['type' => 'other']);

        $this->assertInstanceOf(TextareaType::class, $form->get('details')->getConfig()->getType()->getInnerType());

        $form->submit(['type' => 'foo']);
        $this->assertInstanceOf(TextType::class, $form->get('details')->getConfig()->getType()->getInnerType());
    }

    public function testOptionsAsArray()
    {
        $form = $this->createForm(['type' => TextType::class, 'options' => ['label' => 'Details']]);

        $this->assertSame('Details', $form->get('details')->getConfig()->getOption('label'));
    }

    public function testOptionsAsCallableReceivesTheDependenciesData()
    {
        $form = $this->createForm([
            'type' => TextType::class,
            'options' => static fn (?string $type): array => ['label' => 'Details for '.$type],
        ], ['type' => 'other']);

        $this->assertSame('Details for other', $form->get('details')->getConfig()->getOption('label'));

        $form->submit(['type' => 'foo']);
        $this->assertSame('Details for foo', $form->get('details')->getConfig()->getOption('label'));
    }

    public function testTypeExtension()
    {
        $extension = new class extends AbstractTypeExtension {
            public static function getExtendedTypes(): iterable
            {
                return [DynamicType::class];
            }

            public function configureOptions(OptionsResolver $resolver): void
            {
                $resolver->setDefault('type', TextareaType::class);
            }
        };

        $factory = (new FormFactoryBuilder())->addTypeExtension($extension)->getFormFactory();
        $form = $factory->createBuilder()
            ->add('details', DynamicType::class, ['dependencies' => 'type'])
            ->add('type', TextType::class)
            ->getForm();

        $this->assertInstanceOf(TextareaType::class, $form->get('details')->getConfig()->getType()->getInnerType());
    }

    private function createForm(array $options, ?array $data = null): FormInterface
    {
        return Forms::createFormFactory()->createBuilder(options: ['data' => $data])
            ->add('type', TextType::class)
            ->add('details', DynamicType::class, ['dependencies' => 'type'] + $options)
            ->getForm();
    }
}
