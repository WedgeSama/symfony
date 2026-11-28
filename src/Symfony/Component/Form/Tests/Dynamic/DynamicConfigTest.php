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
use Symfony\Component\Form\Dynamic\DynamicConfig;
use Symfony\Component\Form\FormEvents;

class DynamicConfigTest extends TestCase
{
    public function testIsReadyReturnsCorrectlyBasedOnDependencies(): void
    {
        $fieldConfig = new DynamicConfig('state', ['country']);

        $this->assertFalse($fieldConfig->isReady([], FormEvents::PRE_SET_DATA));
        $this->assertTrue($fieldConfig->isReady(['country' => 'United States'], FormEvents::PRE_SET_DATA));
        $this->assertTrue($fieldConfig->isReady(['country' => 'United States'], FormEvents::POST_SUBMIT));
        $this->assertTrue($fieldConfig->isReady(['country' => 'United States', 'extra' => 'field'], FormEvents::POST_SUBMIT));
    }

    public function testIsReadyReturnsFalseIfCallbackExecuted(): void
    {
        $fieldConfig = new DynamicConfig('state', ['country']);

        $this->assertTrue($fieldConfig->isReady(['country' => 'United States'], FormEvents::PRE_SET_DATA));

        $fieldConfig->execute(['country' => 'United States'], FormEvents::PRE_SET_DATA);

        $this->assertFalse($fieldConfig->isReady(['country' => 'United States'], FormEvents::PRE_SET_DATA));
        $this->assertTrue($fieldConfig->isReady(['country' => 'United States'], FormEvents::POST_SUBMIT));
    }

    public function testIsReadyThrowsOnInvalidEventName(): void
    {
        $fieldConfig = new DynamicConfig('state', ['country']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid event name "foo".');

        $fieldConfig->isReady(['country' => 'United States'], 'foo');
    }

    public function testExecutePassesDependencyDataToCallables(): void
    {
        $args = [];
        $fieldConfig = new DynamicConfig(
            'state',
            ['country', 'shouldHideRandomStates'],
            static function ($country, $shouldHideRandomStates) use (&$args) {
                $args['condition'] = [$country, $shouldHideRandomStates];

                return true;
            },
            static function ($country, $shouldHideRandomStates) use (&$args) {
                $args['type'] = [$country, $shouldHideRandomStates];

                return 'text';
            },
            static function ($country, $shouldHideRandomStates) use (&$args) {
                $args['options'] = [$country, $shouldHideRandomStates];

                return ['required' => false];
            },
        );

        $result = $fieldConfig->execute(['country' => 'United States', 'shouldHideRandomStates' => true, 'extra' => 'field'], FormEvents::PRE_SET_DATA);

        $this->assertSame(['text', ['required' => false]], $result);
        $this->assertSame(['condition' => ['United States', true], 'type' => ['United States', true], 'options' => ['United States', true]], $args);
    }

    public function testExecuteReturnsNullWhenConditionIsNotMet(): void
    {
        $fieldConfig = new DynamicConfig('state', ['country'], 'country == "France"');

        $this->assertNull($fieldConfig->execute(['country' => 'United States'], FormEvents::PRE_SET_DATA));
    }
}
