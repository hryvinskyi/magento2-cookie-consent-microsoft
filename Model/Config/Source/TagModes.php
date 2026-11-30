<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Phrase;

/**
 * The implementations of Microsoft consent mode a single tag can take: the shared setting first, as the empty
 * option, then every implementation the shared setting offers
 */
class TagModes implements OptionSourceInterface
{
    /**
     * @param OptionSourceInterface $modes the options of the shared implementation setting
     */
    public function __construct(private readonly OptionSourceInterface $modes)
    {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase|string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('Same as Implementation')]];
        /** @var list<array{value: string|int, label: Phrase|string}> $shared */
        $shared = $this->modes->toOptionArray();
        foreach ($shared as $option) {
            $options[] = ['value' => (string) $option['value'], 'label' => $option['label']];
        }

        return $options;
    }
}
