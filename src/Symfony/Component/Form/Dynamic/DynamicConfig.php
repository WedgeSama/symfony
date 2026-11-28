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
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Form\FormEvents;

/**
 * Holds the configuration for a dynamic field and what listeners have been executed.
 *
 * @author Ryan Weaver
 * @author Benjamin Georgeault <git@wedgesama.fr>
 *
 * @internal
 */
final class DynamicConfig
{
    public array $callbackExecuted = [
        FormEvents::PRE_SET_DATA => false,
        FormEvents::POST_SUBMIT => false,
    ];

    /**
     * @param bool|string|Expression|callable $condition
     * @param string|callable|null            $type
     * @param array|callable                  $options
     */
    public function __construct(
        public string $name,
        public array $dependencies,
        public mixed $condition = true,
        public mixed $type = null,
        public mixed $options = [],
    ) {
    }

    public function isReady(array $availableDependencyData, string $eventName): bool
    {
        if (!\array_key_exists($eventName, $this->callbackExecuted)) {
            throw new \InvalidArgumentException(\sprintf('Invalid event name "%s".', $eventName));
        }

        if ($this->callbackExecuted[$eventName]) {
            return false;
        }

        return array_all($this->dependencies, static fn ($dependency) => \array_key_exists($dependency, $availableDependencyData));
    }

    /**
     * @return array{0: ?string, 1: array}|null The type and the options of the field, or null if the field must not be part of the form
     */
    public function execute(array $availableDependencyData, string $eventName): ?array
    {
        $this->callbackExecuted[$eventName] = true;

        $values = array_map(static fn (string $dependency) => $availableDependencyData[$dependency], $this->dependencies);

        $condition = $this->condition;
        if ($condition instanceof Expression || \is_string($condition)) {
            $condition = (new ExpressionLanguage())->evaluate($condition, array_combine($this->dependencies, $values));
        } elseif (!\is_bool($condition)) {
            $condition = $condition(...$values);
        }

        if (!$condition) {
            return null;
        }

        return [
            null === $this->type || \is_string($this->type) ? $this->type : ($this->type)(...$values),
            \is_array($this->options) ? $this->options : ($this->options)(...$values),
        ];
    }
}
