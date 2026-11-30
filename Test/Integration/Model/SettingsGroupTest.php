<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Model;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Structure\Element\Field;
use Magento\Config\Model\Config\Structure\Element\Group;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Microsoft group is in the consent section of the configuration structure, and every select that names a
 * category offers the store's categories by code
 */
#[AppArea('adminhtml')]
class SettingsGroupTest extends TestCase
{
    private const GROUP = 'hryvinskyi_cookie_consent/microsoft';

    public function testTheGroupHoldsEveryFieldInOrder(): void
    {
        $group = $this->structure()->getElement(self::GROUP);
        self::assertInstanceOf(Group::class, $group);

        $fields = [];
        foreach ($group->getChildren() as $child) {
            $fields[] = $child->getId();
        }

        self::assertSame(
            [
                'enabled',
                'uet_enabled',
                'uet_mode',
                'uet_category',
                'clarity_enabled',
                'clarity_mode',
                'clarity_category',
                'mode',
                'basic_category',
                'ad_storage_category',
                'analytics_storage_category',
            ],
            $fields
        );
    }

    #[DbIsolation(true)]
    #[DataProvider('categorySelects')]
    public function testACategorySelectOffersTheStoresCategoriesByCode(string $field): void
    {
        $element = $this->structure()->getElement(self::GROUP . '/' . $field);
        self::assertInstanceOf(Field::class, $element);

        $categories = Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $categories);
        $codes = array_map(
            static fn (CategoryInterface $category): string => $category->getCode(),
            $categories->getList()
        );

        self::assertNotEmpty($codes);
        self::assertSame($codes, array_column($element->getOptions(), 'value'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function categorySelects(): array
    {
        $fields = ['basic_category', 'ad_storage_category', 'analytics_storage_category'];

        return array_combine($fields, array_map(static fn (string $field): array => [$field], $fields));
    }

    #[DbIsolation(true)]
    #[DataProvider('tagCategorySelects')]
    public function testATagCategorySelectOffersTheSharedCategoryThenTheStoresCategoriesByCode(string $field): void
    {
        $element = $this->structure()->getElement(self::GROUP . '/' . $field);
        self::assertInstanceOf(Field::class, $element);

        $categories = Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $categories);
        $codes = array_map(
            static fn (CategoryInterface $category): string => $category->getCode(),
            $categories->getList()
        );

        self::assertNotEmpty($codes);
        self::assertSame(['', ...$codes], array_column($element->getOptions(), 'value'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function tagCategorySelects(): array
    {
        $fields = ['uet_category', 'clarity_category'];

        return array_combine($fields, array_map(static fn (string $field): array => [$field], $fields));
    }

    public function testTheModeSelectOffersTheTwoImplementations(): void
    {
        $element = $this->structure()->getElement(self::GROUP . '/mode');
        self::assertInstanceOf(Field::class, $element);

        self::assertSame(['advanced', 'basic'], array_column($element->getOptions(), 'value'));
    }

    #[DataProvider('tagModeSelects')]
    public function testATagModeSelectOffersTheSharedSettingThenTheTwoImplementations(string $field): void
    {
        $element = $this->structure()->getElement(self::GROUP . '/' . $field);
        self::assertInstanceOf(Field::class, $element);

        self::assertSame(['', 'advanced', 'basic'], array_column($element->getOptions(), 'value'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function tagModeSelects(): array
    {
        $fields = ['uet_mode', 'clarity_mode'];

        return array_combine($fields, array_map(static fn (string $field): array => [$field], $fields));
    }

    public function testTheSharedCategoryDoesNotWaitForTheSharedImplementationToBeBasic(): void
    {
        $element = $this->structure()->getElement(self::GROUP . '/basic_category');
        self::assertInstanceOf(Field::class, $element);

        self::assertSame([], $element->getDependencies('', 'default'));
    }

    private function structure(): Structure
    {
        $structure = Bootstrap::getObjectManager()->get(Structure::class);
        self::assertInstanceOf(Structure::class, $structure);

        return $structure;
    }
}
