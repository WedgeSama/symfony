<?php

/*
 * This file is part of the Symfony package.
 *
 * (c) Fabien Potencier <fabien@symfony.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\Form\Dynamic;

use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Declares a field that depends on the data of other fields.
 *
 * The type is never part of the form: the field it describes is added to (or removed
 * from) the form according to the data of the fields it depends on.
 * The callable options receive the data of the dependencies, in the order of "dependencies".
 *
 * @author Benjamin Georgeault <git@wedgesama.fr>
 */
final class DynamicType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('dependencies');
        $resolver->setDefaults([
            'condition' => true,
            'type' => null,
            'options' => [],
        ]);

        // The names of the fields the field depends on
        $resolver->setAllowedTypes('dependencies', ['string', 'string[]']);
        $resolver->setNormalizer('dependencies', static fn (Options $options, string|array $dependencies): array => (array) $dependencies);

        // Whether the field is part of the form: a boolean, a callable returning a boolean or an expression
        // (as a string or an Expression) evaluated with the data of the dependencies, indexed by the name of the dependency
        $resolver->setAllowedTypes('condition', ['bool', 'string', 'callable', Expression::class]);

        // The type of the field, a callable returning it, or null to guess it
        $resolver->setAllowedTypes('type', ['null', 'string', 'callable']);

        // The options of the field, or a callable returning them
        $resolver->setAllowedTypes('options', ['array', 'callable']);
    }

    public function getParent(): null
    {
        return null;
    }
}
