<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRuleData;

/**
 * Builds the consent core's blocking rule, which refuses a category code outside the grammar, as its container would
 */
class BlockingRuleDataFactoryFake implements BlockingRuleDataFactoryInterface
{
    public function create(
        RulePatternInterface $pattern,
        string $categoryCode,
        string $label = ''
    ): BlockingRuleDataInterface {
        return new BlockingRuleData(new CategoryCodeGrammarFake(), $pattern, $categoryCode, $label);
    }
}
