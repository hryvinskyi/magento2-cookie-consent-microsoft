<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Model;

use Hryvinskyi\CookieConsent\Api\ContributedRulesInterface;
use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The consent core's contributed rules, through the real container, show one row for each Microsoft tag, each in
 * its own state
 */
#[AppArea('adminhtml')]
class MicrosoftRowTest extends TestCase
{
    public function testThereAreTwoMicrosoftRowsWithTheirOwnCodesAndLabels(): void
    {
        $rows = $this->microsoftRows();

        self::assertSame(['microsoft_uet', 'microsoft_clarity'], array_keys($rows));
        self::assertSame('Microsoft Advertising', $rows['microsoft_uet']->getLabel());
        self::assertSame('Microsoft Clarity', $rows['microsoft_clarity']->getLabel());
    }

    #[Config(MicrosoftSettings::XML_PATH_UET_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_UET_CATEGORY, 'statistics', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_MODE, 'advanced', ScopeInterface::SCOPE_STORE, 'default')]
    public function testEachTagIsInItsOwnState(): void
    {
        $rows = $this->microsoftRows();

        self::assertSame('held_back', $rows['microsoft_uet']->getStatus()->value);
        self::assertSame('statistics', $rows['microsoft_uet']->getCategoryCode());
        self::assertContains('bat.bing.com', $rows['microsoft_uet']->getAddresses());
        self::assertSame('passed_through', $rows['microsoft_clarity']->getStatus()->value);
        self::assertSame('', $rows['microsoft_clarity']->getCategoryCode());
        self::assertNotSame('', $rows['microsoft_clarity']->getHowItWorks());
    }

    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATagTheStoreDoesNotUseIsOffWithItsReason(): void
    {
        $rows = $this->microsoftRows();

        self::assertSame('off', $rows['microsoft_clarity']->getStatus()->value);
        self::assertSame('Switched off in Advanced settings', $rows['microsoft_clarity']->getReason());
        self::assertNotSame('off', $rows['microsoft_uet']->getStatus()->value);
    }

    /**
     * The Microsoft rows by their source's code, in the order the pool lists them
     *
     * @return array<string, ContributedRuleRowInterface>
     */
    private function microsoftRows(): array
    {
        $contributed = Bootstrap::getObjectManager()->create(ContributedRulesInterface::class);
        self::assertInstanceOf(ContributedRulesInterface::class, $contributed);

        $rows = [];
        foreach ($contributed->describeAll() as $row) {
            if (str_starts_with($row->getSourceCode(), 'microsoft_')) {
                $rows[$row->getSourceCode()] = $row;
            }
        }

        return $rows;
    }
}
