<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;

/**
 * The consent core's settings: managed on every store but the ones listed, opt-in, a year
 */
class ConsentSettingsFake implements ConsentSettingsInterface
{
    /**
     * @param list<int> $disabledStores
     */
    public function __construct(private readonly array $disabledStores = [])
    {
    }

    public function isEnabled(int $storeId): bool
    {
        return !in_array($storeId, $this->disabledStores, true);
    }

    public function getModel(int $storeId): ConsentModel
    {
        return ConsentModel::OptIn;
    }

    public function getLifetime(int $storeId): int
    {
        return 31536000;
    }

    public function appliesPrivacySignal(int $storeId): bool
    {
        return true;
    }

    public function reloadsOnWithdraw(int $storeId): bool
    {
        return true;
    }
}
