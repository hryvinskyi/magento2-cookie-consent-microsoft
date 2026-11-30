<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Config\Source;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftMode;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The two implementations of Microsoft consent mode as options of the setting, advanced first
 */
class Modes implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (MicrosoftMode::cases() as $mode) {
            $options[] = ['value' => $mode->value, 'label' => $this->label($mode)];
        }

        return $options;
    }

    /**
     * What the person configuring reads for a mode
     *
     * @param MicrosoftMode $mode
     * @return Phrase
     */
    private function label(MicrosoftMode $mode): Phrase
    {
        return match ($mode) {
            MicrosoftMode::Advanced => __('Advanced: tags load at once and adapt to the consent'),
            MicrosoftMode::Basic => __('Basic: tags load only after their category is allowed'),
        };
    }
}
