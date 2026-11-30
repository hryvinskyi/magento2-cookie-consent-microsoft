<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Model;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftMode;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettingsInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The container's settings reader is this module's, reads the shipped defaults of a store view, and reads a store
 * view's own value over them
 */
class MicrosoftSettingsTest extends TestCase
{
    public function testTheShippedDefaultsAreTheDocumentedOnes(): void
    {
        $settings = $this->settings();
        $storeId = $this->storeId();

        self::assertInstanceOf(MicrosoftSettings::class, $settings);
        self::assertTrue($settings->isEnabled($storeId));
        self::assertTrue($settings->isUetEnabled($storeId));
        self::assertTrue($settings->isClarityEnabled($storeId));
        self::assertSame(MicrosoftMode::Advanced, $settings->getMode($storeId));
        self::assertSame(MicrosoftSettings::MAPPING_DEFAULTS, $settings->getMapping($storeId));
        self::assertSame('marketing', $settings->getBasicCategory($storeId));
    }

    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(
        MicrosoftSettings::XML_PATH_ANALYTICS_STORAGE_CATEGORY,
        'marketing',
        ScopeInterface::SCOPE_STORE,
        'default'
    )]
    #[Config(MicrosoftSettings::XML_PATH_AD_STORAGE_CATEGORY, 'Not A Code', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAStoreViewsOwnValuesAreReadAndABrokenOneFallsBack(): void
    {
        $settings = $this->settings();
        $storeId = $this->storeId();

        self::assertSame(MicrosoftMode::Basic, $settings->getMode($storeId));
        self::assertFalse($settings->isClarityEnabled($storeId));
        self::assertSame('marketing', $settings->getMapping($storeId)['analytics_storage']);
        self::assertSame('marketing', $settings->getMapping($storeId)['ad_storage']);
    }

    private function settings(): MicrosoftSettingsInterface
    {
        $settings = Bootstrap::getObjectManager()->get(MicrosoftSettingsInterface::class);
        self::assertInstanceOf(MicrosoftSettingsInterface::class, $settings);

        return $settings;
    }

    private function storeId(): int
    {
        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }
}
