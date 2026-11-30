<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Config;

/**
 * How a store implements Microsoft consent mode for its advertising and session-analytics tags
 *
 * In the advanced implementation the tags load with the page and adapt to the consent they are told. In the basic
 * implementation they must not load before the visitor allowed them, so the storefront holds them back.
 */
enum MicrosoftMode: string
{
    case Advanced = 'advanced';
    case Basic = 'basic';

    /**
     * Whether the storefront holds the tags back until their category is allowed
     *
     * @return bool
     */
    public function holdsTagsBack(): bool
    {
        return $this === self::Basic;
    }
}
