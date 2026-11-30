<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Wizard;

use Hryvinskyi\AdminSetupWizard\Api\SettingDescriptorsInterface;
use Hryvinskyi\AdminSetupWizard\Api\WizardContributionInterface;
use Hryvinskyi\AdminSetupWizard\Api\WizardStateInterface;
use Hryvinskyi\AdminSetupWizard\Model\Config\SettingLocks;
use Hryvinskyi\AdminSetupWizard\Model\Saving\ChangePlanner;
use Hryvinskyi\AdminSetupWizard\Model\Saving\WizardSaver;
use Hryvinskyi\AdminSetupWizard\Model\Session\WizardSession;
use Hryvinskyi\AdminSetupWizard\Model\Setting\ScopedValuesReader;
use Hryvinskyi\AdminSetupWizard\Model\Setting\WizardState;
use Hryvinskyi\AdminSetupWizard\Model\Wizard\WizardAccess;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRows;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Wizard\ConsentWizardData;
use Hryvinskyi\CookieConsent\Model\Wizard\ContributedRuleSwitches;
use Hryvinskyi\CookieConsent\Model\Wizard\RuleSourceCodes;
use Hryvinskyi\CookieConsent\Model\Wizard\Section\RowsSection;
use Hryvinskyi\CookieConsent\Model\Wizard\SettingFlags;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftTag;
use Hryvinskyi\CookieConsentMicrosoft\Model\Rule\MicrosoftRules;
use Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * Microsoft's two rows of the consent wizard's Blocking step through the real container: the wizard's data carries
 * one row for the advertising tag and one for the session-analytics tag, each editing its own tag's implementation
 * and category and showing the shared ones while its own hold none; saving one row's settings changes what that
 * tag's rule source holds back and nothing of the other's
 *
 * Every write is rolled back with the test's transaction, the configuration is read again, and the consent core's
 * cache type is emptied for each test and put back as it was.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class MicrosoftWizardRowsTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const SAVE = 'backend/hryvinskyi_setup_wizard/wizard/save/id/cookie_consent';
    private const CONSENT_CACHE_TYPE = 'hryvinskyi_cookie_consent';
    private const CONSENT_ENABLED = 'hryvinskyi_cookie_consent/general/enabled';
    private const PART = '#parts\[([\'"])signal-microsoft\1\]#';

    /**
     * The first words of the labels of each tag's rules, by the tag's value
     */
    private const LABELS = [
        'uet' => 'Microsoft Advertising',
        'clarity' => 'Microsoft Clarity',
    ];

    /**
     * Services that hold the wizard's settings, the rule source pool or the row pool
     */
    private const HOLDERS = [
        WizardAccess::class,
        ChangePlanner::class,
        WizardSaver::class,
        WizardState::class,
        WizardSession::class,
        ScopedValuesReader::class,
        SettingLocks::class,
        RuleSourceCodes::class,
        SettingFlags::class,
        ManagedRows::class,
        RowsSection::class,
        ConsentWizardData::class,
        ContributedRuleSwitches::class,
        RuleCollector::class,
    ];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::SAVE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * @var CacheTypeSwitch|null
     */
    private ?CacheTypeSwitch $consentCache = null;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->consentCache = new CacheTypeSwitch(self::CONSENT_CACHE_TYPE);
        $this->dropHolders();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, ['changes' => []]);
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->consentCache?->restore();
        $this->consentCache = null;
        $this->dropHolders();
        $this->reinitConfig();
        parent::tearDown();
    }

    #[Config(MicrosoftSettings::XML_PATH_ENABLED, '1')]
    #[Config(MicrosoftSettings::XML_PATH_UET_ENABLED, '1')]
    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '1')]
    public function testTheWizardCarriesOneRowForEachTagWithItsOwnSettingsAndTheSharedOnesAsFallback(): void
    {
        $rows = $this->rows();

        self::assertSame(['microsoft_uet', 'microsoft_clarity'], array_keys($rows));
        self::assertSame(['Microsoft Advertising', 'Microsoft Clarity'], array_column($rows, 'title'));
        self::assertSame(['Microsoft', 'Microsoft'], array_column($rows, 'provider'));
        $shared = ['onValue' => 'basic', 'offValue' => 'advanced', 'switchFallback' => 'microsoft_mode',
            'categoryFallback' => 'microsoft_category', 'kind' => 'script', 'readOnly' => false];
        self::assertEquals(
            $shared + [
                'addresses' => ['bat.bing.com'],
                'switchSetting' => 'microsoft_uet_mode',
                'categorySetting' => 'microsoft_uet_category',
                'enabled' => ['microsoft_enabled', 'microsoft_uet_enabled'],
            ],
            array_intersect_key($rows['microsoft_uet'], $shared + array_flip([
                'addresses', 'switchSetting', 'categorySetting', 'enabled',
            ]))
        );
        self::assertEquals(
            $shared + [
                'addresses' => ['www.clarity.ms', 'scripts.clarity.ms'],
                'switchSetting' => 'microsoft_clarity_mode',
                'categorySetting' => 'microsoft_clarity_category',
                'enabled' => ['microsoft_enabled', 'microsoft_clarity_enabled'],
            ],
            array_intersect_key($rows['microsoft_clarity'], $shared + array_flip([
                'addresses', 'switchSetting', 'categorySetting', 'enabled',
            ]))
        );
        self::assertSame(
            [
                'microsoft_enabled' => MicrosoftSettings::XML_PATH_ENABLED,
                'microsoft_uet_enabled' => MicrosoftSettings::XML_PATH_UET_ENABLED,
                'microsoft_clarity_enabled' => MicrosoftSettings::XML_PATH_CLARITY_ENABLED,
                'microsoft_mode' => MicrosoftSettings::XML_PATH_MODE,
                'microsoft_category' => MicrosoftSettings::XML_PATH_BASIC_CATEGORY,
                'microsoft_uet_mode' => MicrosoftSettings::XML_PATH_UET_MODE,
                'microsoft_uet_category' => MicrosoftSettings::XML_PATH_UET_CATEGORY,
                'microsoft_clarity_mode' => MicrosoftSettings::XML_PATH_CLARITY_MODE,
                'microsoft_clarity_category' => MicrosoftSettings::XML_PATH_CLARITY_CATEGORY,
            ],
            $this->paths([
                'microsoft_enabled', 'microsoft_uet_enabled', 'microsoft_clarity_enabled', 'microsoft_mode',
                'microsoft_category', 'microsoft_uet_mode', 'microsoft_uet_category', 'microsoft_clarity_mode',
                'microsoft_clarity_category',
            ])
        );
    }

    public function testWhileATagsOwnSettingsAreEmptyBothRowsShowTheSharedModeAndCategory(): void
    {
        $this->saveSettings(['microsoft_mode' => 'basic', 'microsoft_category' => 'statistics']);
        $state = $this->state();

        self::assertSame('', $this->stored($state, 'microsoft_uet_mode'));
        self::assertSame('', $this->stored($state, 'microsoft_clarity_category'));
        self::assertSame('basic', $this->stored($state, 'microsoft_mode'));
        self::assertSame('statistics', $this->stored($state, 'microsoft_category'));
        self::assertSame(
            ['uet' => ['statistics'], 'clarity' => ['statistics']],
            $this->contributedCategories(),
            'both tags follow the shared implementation and category'
        );
    }

    public function testSavingOneRowsSwitchWritesThatTagsOwnSettingOnly(): void
    {
        $this->saveSettings(['microsoft_mode' => 'basic', 'microsoft_category' => 'statistics']);
        $this->saveSettings(['microsoft_uet_mode' => 'advanced']);
        $state = $this->state();

        self::assertSame('advanced', $this->stored($state, 'microsoft_uet_mode'));
        self::assertSame('', $this->stored($state, 'microsoft_clarity_mode'));
        self::assertSame('basic', $this->stored($state, 'microsoft_mode'));
        self::assertSame(
            ['uet' => [], 'clarity' => ['statistics']],
            $this->contributedCategories(),
            'the other tag keeps the shared implementation and its rules'
        );
        self::assertMatchesRegularExpression(
            self::PART,
            $this->script(),
            'the signal stays while a tag is switched off'
        );
    }

    public function testSavingOneRowsCategoryMovesThatTagsRulesOnly(): void
    {
        $this->saveSettings(['microsoft_mode' => 'basic']);
        $this->saveSettings(['microsoft_clarity_category' => 'statistics']);

        self::assertSame(
            ['uet' => ['marketing'], 'clarity' => ['statistics']],
            $this->contributedCategories()
        );
    }

    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '0')]
    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    public function testATagTheStoreDoesNotUseHasAReadOnlyRowAndItsSiblingStaysEditable(): void
    {
        $rows = $this->rows();

        self::assertSame(
            [false, null, true, RowsSection::READ_ONLY_SWITCHED_OFF],
            [
                $rows['microsoft_uet']['readOnly'] ?? null,
                $rows['microsoft_uet']['readOnlyReason'] ?? null,
                $rows['microsoft_clarity']['readOnly'] ?? null,
                $rows['microsoft_clarity']['readOnlyReason'] ?? null,
            ]
        );
        self::assertSame(['uet' => ['marketing'], 'clarity' => []], $this->contributedCategories());
    }

    #[Config(MicrosoftSettings::XML_PATH_ENABLED, '0')]
    #[Config(MicrosoftSettings::XML_PATH_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_MODE, 'basic', ScopeInterface::SCOPE_STORE, 'default')]
    public function testWithTheModuleSwitchedOffBothRowsAreReadOnlyAndNothingIsContributed(): void
    {
        $rows = $this->rows();

        self::assertSame(
            [true, true],
            [$rows['microsoft_uet']['readOnly'] ?? null, $rows['microsoft_clarity']['readOnly'] ?? null]
        );
        self::assertSame(['uet' => [], 'clarity' => []], $this->contributedCategories());
    }

    /**
     * The Microsoft rows of the wizard's `rows` data, keyed by source code
     *
     * @return array<string, array<mixed>>
     */
    private function rows(): array
    {
        $data = $this->testObjectManager()->get(ConsentWizardData::class);
        self::assertInstanceOf(WizardContributionInterface::class, $data);
        $section = $this->at($data->getExtensionData(), 'cookie_consent', RowsSection::KEY);
        self::assertIsArray($section, 'the wizard\'s data holds the rows');
        $rows = [];
        foreach (MicrosoftTag::cases() as $tag) {
            $code = MicrosoftRules::CODE_PREFIX . $tag->value;
            self::assertIsArray($section[$code] ?? null, 'the row of ' . $code . ' is in the wizard\'s data');
            $rows[$code] = $section[$code];
        }

        return $rows;
    }

    /**
     * What the wizard reports for each of its settings
     *
     * @return array<string, array<mixed>>
     */
    private function state(): array
    {
        $state = $this->testObjectManager()->get(WizardStateInterface::class);
        self::assertInstanceOf(WizardStateInterface::class, $state);
        $settings = [];
        foreach ($state->forWizard(ContributedRuleSwitches::WIZARD_ID)['settings'] as $setting) {
            $settings[$setting['key']] = $setting;
        }

        return $settings;
    }

    /**
     * The value stored for a setting at the default scope; empty when none is
     *
     * @param array<string, array<mixed>> $state
     * @param string $key
     * @return string
     */
    private function stored(array $state, string $key): string
    {
        self::assertArrayHasKey($key, $state, 'the wizard reports the setting ' . $key);
        $values = $state[$key]['values'] ?? [];
        $value = (is_array($values) || is_object($values) ? (array) $values : [])['default'] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * The configuration path of each of the consent wizard's settings named
     *
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function paths(array $keys): array
    {
        $descriptors = $this->testObjectManager()->get(SettingDescriptorsInterface::class);
        self::assertInstanceOf(SettingDescriptorsInterface::class, $descriptors);
        $paths = [];
        foreach ($keys as $key) {
            $paths[$key] = $descriptors->get(ContributedRuleSwitches::WIZARD_ID, $key)->getPath();
        }

        return $paths;
    }

    /**
     * Save settings at the default scope through the wizard package's endpoint
     *
     * @param array<string, mixed> $values setting key to value
     * @return void
     */
    private function saveSettings(array $values): void
    {
        $changes = [];
        foreach ($values as $key => $value) {
            $changes[] = ['scope' => 'default', 'key' => $key, 'op' => 'set', 'value' => $value];
        }
        $answer = $this->post(self::SAVE, ['changes' => $changes]);
        self::assertIsArray($answer['results'] ?? null);
        self::assertSame(
            array_fill(0, count($changes), 'saved'),
            array_column($answer['results'], 'status'),
            (string) json_encode($answer['results'])
        );
        $this->reinitConfig();
        $this->dropHolders();
    }

    /**
     * The categories each tag's rules wait for on the default store view, by the tag's value, one per rule
     *
     * @return array<string, list<string>>
     */
    private function contributedCategories(): array
    {
        $collector = $this->testObjectManager()->get(RuleCollector::class);
        self::assertInstanceOf(RuleCollector::class, $collector);
        $categories = array_fill_keys(array_keys(self::LABELS), []);
        foreach ($collector->collect($this->storeViewId()) as $rule) {
            self::assertInstanceOf(BlockingRuleDataInterface::class, $rule);
            foreach (self::LABELS as $tag => $prefix) {
                if (str_starts_with($rule->getLabel(), $prefix)) {
                    $categories[$tag][$rule->getCategoryCode()] = $rule->getCategoryCode();
                }
            }
        }

        return array_map('array_values', $categories);
    }

    /**
     * The default store view's runtime script, through an assembler of its own
     *
     * @return string
     */
    private function script(): string
    {
        $config = $this->testObjectManager()->get(MutableScopeConfigInterface::class);
        self::assertInstanceOf(MutableScopeConfigInterface::class, $config);
        $config->setValue(self::CONSENT_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default');
        $assembler = $this->testObjectManager()->create(RuntimeScriptInterface::class);
        self::assertInstanceOf(RuntimeScriptInterface::class, $assembler);

        return $assembler->forStore($this->storeViewId());
    }

    /**
     * Drop every service that holds what a save changes
     *
     * @return void
     */
    private function dropHolders(): void
    {
        foreach (self::HOLDERS as $holder) {
            $this->testObjectManager()->removeSharedInstance($holder);
        }
    }

    /**
     * Read the configuration again
     *
     * @return void
     */
    private function reinitConfig(): void
    {
        $config = $this->testObjectManager()->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }
}
