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
 * The categories a single tag can be held back until: the shared category first, as the empty option, then every
 * category the store has
 */
class TagCategories implements OptionSourceInterface
{
    /**
     * @param OptionSourceInterface $categories the store's categories, by code
     */
    public function __construct(private readonly OptionSourceInterface $categories)
    {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: Phrase|string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('Same as the shared category')]];
        /** @var list<array{value: string|int, label: Phrase|string}> $shared */
        $shared = $this->categories->toOptionArray();
        foreach ($shared as $option) {
            $options[] = ['value' => (string) $option['value'], 'label' => $option['label']];
        }

        return $options;
    }
}
