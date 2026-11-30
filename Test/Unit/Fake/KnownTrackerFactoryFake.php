<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;

/**
 * Builds the consent core's catalogue entry, which refuses what an entry may not hold, as its container would
 */
class KnownTrackerFactoryFake implements KnownTrackerFactoryInterface
{
    public function create(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purposePhrase,
        string $retentionPhrase,
        bool $required
    ): KnownTrackerInterface {
        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammarFake(),
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            $purposePhrase,
            $retentionPhrase,
            $required
        );
    }
}
