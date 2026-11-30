<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;

/**
 * Builds the consent core's tracker pattern, which refuses a pattern outside the grammar, as its container would
 */
class TrackerPatternFactoryFake implements TrackerPatternFactoryInterface
{
    public function create(string $value): TrackerPatternInterface
    {
        return new TrackerPattern($value);
    }
}
