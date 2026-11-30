<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Config;

/**
 * The two Microsoft tags a store can use, each with settings and blocking rules of its own
 *
 * @api
 */
enum MicrosoftTag: string
{
    /** The advertising tag (UET) */
    case Uet = 'uet';

    /** The session-analytics tag (Clarity) */
    case Clarity = 'clarity';
}
