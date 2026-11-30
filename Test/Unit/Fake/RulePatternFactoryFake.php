<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RulePattern;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\AddressRuleSyntax;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\InlineRuleSyntax;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\RuleSyntaxPool;

/**
 * Builds the consent core's rule pattern over its syntaxes, which refuse a pattern outside the grammar of its target,
 * as its container would
 */
class RulePatternFactoryFake implements RulePatternFactoryInterface
{
    public function create(RuleTarget $target, string $value): RulePatternInterface
    {
        $address = new AddressRuleSyntax();
        $syntaxes = new RuleSyntaxPool([
            RuleTarget::ScriptSrc->value => $address,
            RuleTarget::EmbedSrc->value => $address,
            RuleTarget::ScriptInline->value => new InlineRuleSyntax(),
        ]);

        return new RulePattern($syntaxes, $target, $value);
    }
}
