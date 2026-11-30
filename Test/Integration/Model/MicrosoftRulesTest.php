<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Model;

use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Microsoft's rule sources, one per tag, are in the container's rule pool: a store's rule set holds the tags the
 * store uses back behind the tag's category in an implementation that holds tags back, and does not know them in
 * the advanced one
 *
 * The consent core's cache type is switched on and emptied for each test and put back as it was, emptied again,
 * and each test reads through a rule set of its own, so no test answers from rules another setting built.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class MicrosoftRulesTest extends TestCase
{
    private const CONSENT_CACHE_TYPE = 'hryvinskyi_cookie_consent';
    private const UET = 'https://bat.bing.com/bat.js';
    private const CLARITY = 'https://www.clarity.ms/tag/abc123xyz';
    private const CLARITY_LIBRARY = 'https://scripts.clarity.ms/0.8.77/clarity.js';
    private const UET_LOADER = '(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:"123"};'
        . 'o.q=w[u],w[u]=new UET(o),w[u].push("pageLoad")},n=d.createElement(t),n.src=r,n.async=1,'
        . 'i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})'
        . '(window,document,"script","//bat.bing.com/bat.js","uetq");';
    private const CLARITY_LOADER = '(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){'
        . '(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;'
        . 'y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})'
        . '(window, document, "clarity", "script", "abc123xyz");';

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    protected function setUp(): void
    {
        $this->consentCache = new CacheTypeSwitch(self::CONSENT_CACHE_TYPE);
    }

    protected function tearDown(): void
    {
        $this->consentCache->restore();
    }

    public function testThePoolHoldsOneSourceForEachTag(): void
    {
        $collector = Bootstrap::getObjectManager()->get(RuleCollector::class);
        self::assertInstanceOf(RuleCollector::class, $collector);

        $codes = [];
        foreach ($collector->sources() as $name => $source) {
            $codes[$name] = $source->getCode();
        }

        self::assertSame('microsoft_uet', $codes['microsoft_uet'] ?? null);
        self::assertSame('microsoft_clarity', $codes['microsoft_clarity'] ?? null);
        self::assertArrayNotHasKey('microsoft', $codes);
    }

    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheBasicImplementationHoldsBothTagsBackBehindMarketing(): void
    {
        $ruleSet = $this->ruleSet();

        foreach ([self::UET, self::CLARITY, self::CLARITY_LIBRARY] as $script) {
            self::assertSame('marketing', $ruleSet->forScript($script)?->getCategoryCode(), $script);
        }
        self::assertSame('Microsoft Advertising tag', $ruleSet->forScript(self::UET)?->getLabel());
        self::assertSame('marketing', $ruleSet->forInlineScript(self::UET_LOADER)?->getCategoryCode());
        self::assertSame('marketing', $ruleSet->forInlineScript(self::CLARITY_LOADER)?->getCategoryCode());
    }

    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_BASIC_CATEGORY, 'statistics', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheBasicImplementationUsesTheConfiguredCategory(): void
    {
        self::assertSame('statistics', $this->ruleSet()->forScript(self::UET)?->getCategoryCode());
    }

    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATagTheStoreDoesNotUseIsNotHeldBack(): void
    {
        $ruleSet = $this->ruleSet();

        self::assertNotNull($ruleSet->forScript(self::UET));
        self::assertNull($ruleSet->forScript(self::CLARITY));
        self::assertNull($ruleSet->forScript(self::CLARITY_LIBRARY));
        self::assertNull($ruleSet->forInlineScript(self::CLARITY_LOADER));
    }

    #[Config(MicrosoftSettings::XML_PATH_UET_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATagBasicInItsOwnModeIsTheOnlyOneHeldBackWhileTheSharedModeIsAdvanced(): void
    {
        $ruleSet = $this->ruleSet();

        self::assertSame('marketing', $ruleSet->forScript(self::UET)?->getCategoryCode());
        self::assertSame('marketing', $ruleSet->forInlineScript(self::UET_LOADER)?->getCategoryCode());
        self::assertNull($ruleSet->forScript(self::CLARITY));
        self::assertNull($ruleSet->forScript(self::CLARITY_LIBRARY));
        self::assertNull($ruleSet->forInlineScript(self::CLARITY_LOADER));
    }

    #[Config(MicrosoftSettings::XML_PATH_UET_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_UET_CATEGORY, 'statistics', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_BASIC_CATEGORY, 'marketing', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATagsOwnCategoryIsTheOneItIsHeldBackBehind(): void
    {
        self::assertSame('statistics', $this->ruleSet()->forScript(self::UET)?->getCategoryCode());
    }

    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_CLARITY_MODE, 'advanced', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_BASIC_CATEGORY, 'statistics', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATagAdvancedInItsOwnModeIsNotHeldBackWhileTheSharedModeIsBasic(): void
    {
        $ruleSet = $this->ruleSet();

        self::assertSame('statistics', $ruleSet->forScript(self::UET)?->getCategoryCode());
        self::assertNull($ruleSet->forScript(self::CLARITY));
        self::assertNull($ruleSet->forInlineScript(self::CLARITY_LOADER));
    }

    public function testTheAdvancedImplementationHoldsNothingOfMicrosoftsBack(): void
    {
        $ruleSet = $this->ruleSet();

        self::assertNull($ruleSet->forScript(self::UET));
        self::assertNull($ruleSet->forScript(self::CLARITY));
        self::assertNull($ruleSet->forInlineScript(self::UET_LOADER));
    }

    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithMicrosoftConsentOffNothingOfMicrosoftsIsHeldBack(): void
    {
        self::assertNull($this->ruleSet()->forScript(self::UET));
    }

    /**
     * The default store view's rule set, through a reader of its own
     */
    private function ruleSet(): RuleSetInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        $reader = $objectManager->create(StoreRuleSetInterface::class);
        self::assertInstanceOf(StoreRuleSetInterface::class, $reader);
        $storeManager = $objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $reader->forStore((int) $storeManager->getDefaultStoreView()?->getId());
    }
}
