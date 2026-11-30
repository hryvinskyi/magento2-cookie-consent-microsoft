<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\RuleSourceDescriptionFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleSourceDescription;

/**
 * Builds the consent core's rule source description, which refuses one that is not whole, as its container would
 */
class RuleSourceDescriptionFactoryFake implements RuleSourceDescriptionFactoryInterface
{
    public function create(
        string $label,
        RuleSourceStatus $status,
        string $categoryCode,
        string $reason,
        array $addresses,
        string $howItWorks = ''
    ): RuleSourceDescriptionInterface {
        return new RuleSourceDescription(
            new CategoryCodeGrammarFake(),
            $label,
            $status,
            $categoryCode,
            $reason,
            $addresses,
            $howItWorks
        );
    }
}
