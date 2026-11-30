<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\Source\Modes;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\Source\TagModes;
use PHPUnit\Framework\TestCase;

/**
 * A tag's implementation setting offers the shared setting first, as the empty option, then the two implementations
 */
class TagModesTest extends TestCase
{
    public function testTheSharedSettingIsTheEmptyOptionAndTheTwoImplementationsFollow(): void
    {
        $options = (new TagModes(new Modes()))->toOptionArray();

        self::assertSame(['', 'advanced', 'basic'], array_column($options, 'value'));
        self::assertSame('Same as Implementation', (string) $options[0]['label']);
        foreach ($options as $option) {
            self::assertNotSame('', (string) $option['label'], $option['value']);
        }
    }

    public function testTheImplementationsAreTheOnesOfTheSharedSettingsOwnSource(): void
    {
        $modes = new Modes();
        $options = (new TagModes($modes))->toOptionArray();

        self::assertEquals($modes->toOptionArray(), array_slice($options, 1));
    }
}
