<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftMode;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\Source\Modes;
use PHPUnit\Framework\TestCase;

/**
 * The mode setting offers the two implementations, advanced first, each by the value the settings reader knows;
 * only the basic one holds the tags back
 */
class ModesTest extends TestCase
{
    public function testItOffersAdvancedThenBasicWithALabelEach(): void
    {
        $options = (new Modes())->toOptionArray();

        self::assertSame(['advanced', 'basic'], array_column($options, 'value'));
        foreach ($options as $option) {
            self::assertNotSame('', (string) $option['label'], $option['value']);
            self::assertInstanceOf(MicrosoftMode::class, MicrosoftMode::tryFrom($option['value']));
        }
    }

    public function testOnlyTheBasicImplementationHoldsTheTagsBack(): void
    {
        self::assertTrue(MicrosoftMode::Basic->holdsTagsBack());
        self::assertFalse(MicrosoftMode::Advanced->holdsTagsBack());
    }
}
