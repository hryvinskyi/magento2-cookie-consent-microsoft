<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;

/**
 * The category-code grammar as the contract publishes it, matched against the whole string
 */
class CategoryCodeGrammarFake implements CategoryCodeGrammarInterface
{
    public function isValid(string $code): bool
    {
        return preg_match('/' . self::PATTERN . '/D', $code) === 1;
    }
}
