<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Config\Source;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\Source\TagCategories;
use Magento\Framework\Data\OptionSourceInterface;
use PHPUnit\Framework\TestCase;

/**
 * A tag's category setting offers the shared category first, as the empty option, then every category of the store
 */
class TagCategoriesTest extends TestCase
{
    public function testTheSharedCategoryIsTheEmptyOptionAndTheStoresCategoriesFollowInOrder(): void
    {
        $categories = $this->categories([
            ['value' => 'marketing', 'label' => 'Marketing'],
            ['value' => 'statistics', 'label' => 'Statistics (inactive)'],
        ]);

        $options = (new TagCategories($categories))->toOptionArray();

        self::assertSame(['', 'marketing', 'statistics'], array_column($options, 'value'));
        self::assertSame('Same as the shared category', (string) $options[0]['label']);
        self::assertSame(['Marketing', 'Statistics (inactive)'], array_column(array_slice($options, 1), 'label'));
    }

    public function testAStoreWithoutCategoriesOffersOnlyTheEmptyOption(): void
    {
        $options = (new TagCategories($this->categories([])))->toOptionArray();

        self::assertSame([''], array_column($options, 'value'));
    }

    /**
     * @param list<array{value: string, label: string}> $options
     */
    private function categories(array $options): OptionSourceInterface
    {
        return new class ($options) implements OptionSourceInterface {
            /**
             * @param list<array{value: string, label: string}> $options
             */
            public function __construct(private readonly array $options)
            {
            }

            /**
             * @return list<array{value: string, label: string}>
             */
            public function toOptionArray(): array
            {
                return $this->options;
            }
        };
    }
}
