<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftMode;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftTag;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\CategoryCodeGrammarFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The settings reader answers what was saved when a form would have accepted it, and the setting's default for
 * anything else
 */
class MicrosoftSettingsTest extends TestCase
{
    public function testSavedValuesAreReadAsSaved(): void
    {
        $settings = $this->settings([
            'enabled' => '1',
            'uet_enabled' => '0',
            'clarity_enabled' => '1',
            'mode' => 'basic',
            'ad_storage_category' => 'ads',
            'analytics_storage_category' => 'measure_2',
            'basic_category' => 'statistics',
        ]);

        self::assertTrue($settings->isEnabled(1));
        self::assertFalse($settings->isUetEnabled(1));
        self::assertTrue($settings->isClarityEnabled(1));
        self::assertSame(MicrosoftMode::Basic, $settings->getMode(1));
        self::assertSame(
            ['ad_storage' => 'ads', 'analytics_storage' => 'measure_2'],
            $settings->getMapping(1)
        );
        self::assertSame('statistics', $settings->getBasicCategory(1));
    }

    public function testNothingSavedReadsAsTheDefaults(): void
    {
        $settings = $this->settings([]);

        self::assertFalse($settings->isEnabled(1));
        self::assertFalse($settings->isUetEnabled(1));
        self::assertFalse($settings->isClarityEnabled(1));
        self::assertSame(MicrosoftMode::Advanced, $settings->getMode(1));
        self::assertSame(MicrosoftSettings::MAPPING_DEFAULTS, $settings->getMapping(1));
        self::assertSame('marketing', $settings->getBasicCategory(1));
    }

    public function testTheMappingListsBothConsentKeysInOrderWithTheirDefaults(): void
    {
        self::assertSame(
            ['ad_storage' => 'marketing', 'analytics_storage' => 'statistics'],
            MicrosoftSettings::MAPPING_DEFAULTS
        );
    }

    #[DataProvider('notCategoryCodes')]
    public function testAMappingThatIsNotACategoryCodeReadsAsItsDefault(mixed $stored): void
    {
        $mapping = $this->settings(['ad_storage_category' => $stored, 'analytics_storage_category' => $stored])
            ->getMapping(1);

        self::assertSame('marketing', $mapping['ad_storage']);
        self::assertSame('statistics', $mapping['analytics_storage']);
    }

    #[DataProvider('notCategoryCodes')]
    public function testABasicCategoryThatIsNotACategoryCodeReadsAsMarketing(mixed $stored): void
    {
        self::assertSame('marketing', $this->settings(['basic_category' => $stored])->getBasicCategory(1));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function notCategoryCodes(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['Marketing'],
            'a leading digit' => ['1marketing'],
            'a space inside' => ['market ing'],
            'a hyphen' => ['ad-storage'],
            'too long' => [str_repeat('a', 33)],
            'not text' => [['marketing']],
            'a number' => [7],
        ];
    }

    public function testACategoryCodeIsTrimmedAndOneTheStoreMayNotHaveIsKept(): void
    {
        $mapping = $this->settings(['ad_storage_category' => "  advertising\n", 'analytics_storage_category' => 'gone'])
            ->getMapping(1);

        self::assertSame('advertising', $mapping['ad_storage']);
        self::assertSame('gone', $mapping['analytics_storage']);
    }

    #[DataProvider('modes')]
    public function testAModeOutsideTheTwoReadsAsAdvanced(mixed $stored, MicrosoftMode $mode): void
    {
        self::assertSame($mode, $this->settings(['mode' => $stored])->getMode(1));
    }

    /**
     * @return array<string, array{0: mixed, 1: MicrosoftMode}>
     */
    public static function modes(): array
    {
        return [
            'basic' => ['basic', MicrosoftMode::Basic],
            'basic with whitespace' => [' basic ', MicrosoftMode::Basic],
            'advanced' => ['advanced', MicrosoftMode::Advanced],
            'upper case' => ['BASIC', MicrosoftMode::Advanced],
            'unknown' => ['strict', MicrosoftMode::Advanced],
            'not text' => [1, MicrosoftMode::Advanced],
        ];
    }

    public function testATagsOwnModeWinsOverTheSharedOne(): void
    {
        $settings = $this->settings(['mode' => 'advanced', 'uet_mode' => 'basic', 'clarity_mode' => 'advanced']);
        $inverse = $this->settings(['mode' => 'basic', 'uet_mode' => 'advanced', 'clarity_mode' => 'basic']);

        self::assertSame(MicrosoftMode::Basic, $settings->getTagMode(MicrosoftTag::Uet, 1));
        self::assertSame(MicrosoftMode::Advanced, $settings->getTagMode(MicrosoftTag::Clarity, 1));
        self::assertSame(MicrosoftMode::Advanced, $inverse->getTagMode(MicrosoftTag::Uet, 1));
        self::assertSame(MicrosoftMode::Basic, $inverse->getTagMode(MicrosoftTag::Clarity, 1));
    }

    #[DataProvider('notTagModes')]
    public function testATagModeThatIsEmptyOrUnknownReadsAsTheSharedMode(mixed $stored): void
    {
        $basic = $this->settings(['mode' => 'basic', 'uet_mode' => $stored, 'clarity_mode' => $stored]);
        $advanced = $this->settings(['mode' => 'advanced', 'uet_mode' => $stored, 'clarity_mode' => $stored]);
        $unset = $this->settings(['uet_mode' => $stored, 'clarity_mode' => $stored]);

        foreach (MicrosoftTag::cases() as $tag) {
            self::assertSame(MicrosoftMode::Basic, $basic->getTagMode($tag, 1), $tag->value);
            self::assertSame(MicrosoftMode::Advanced, $advanced->getTagMode($tag, 1), $tag->value);
            self::assertSame(MicrosoftMode::Advanced, $unset->getTagMode($tag, 1), $tag->value);
        }
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function notTagModes(): array
    {
        return [
            'empty' => [''],
            'only white space' => ['  '],
            'unknown' => ['strict'],
            'upper case' => ['BASIC'],
            'not text' => [1],
        ];
    }

    public function testATagsOwnCategoryWinsOverTheSharedOne(): void
    {
        $settings = $this->settings([
            'basic_category' => 'statistics',
            'uet_category' => " advertising\n",
            'clarity_category' => 'measure_2',
        ]);

        self::assertSame('advertising', $settings->getTagBasicCategory(MicrosoftTag::Uet, 1));
        self::assertSame('measure_2', $settings->getTagBasicCategory(MicrosoftTag::Clarity, 1));
    }

    #[DataProvider('notCategoryCodes')]
    public function testATagCategoryThatIsNotACategoryCodeReadsAsTheSharedCategory(mixed $stored): void
    {
        $shared = $this->settings(['basic_category' => 'statistics', 'uet_category' => $stored]);
        $none = $this->settings(['uet_category' => $stored]);

        self::assertSame('statistics', $shared->getTagBasicCategory(MicrosoftTag::Uet, 1));
        self::assertSame('marketing', $none->getTagBasicCategory(MicrosoftTag::Uet, 1));
    }

    public function testEachTagReadsItsOwnPathsAndAValueOfOneNeverReachesTheOther(): void
    {
        $uetOnly = $this->settings([
            'uet_mode' => 'basic',
            'uet_category' => 'advertising',
            'uet_enabled' => '1',
        ]);

        self::assertSame(MicrosoftMode::Basic, $uetOnly->getTagMode(MicrosoftTag::Uet, 1));
        self::assertSame(MicrosoftMode::Advanced, $uetOnly->getTagMode(MicrosoftTag::Clarity, 1));
        self::assertSame('advertising', $uetOnly->getTagBasicCategory(MicrosoftTag::Uet, 1));
        self::assertSame('marketing', $uetOnly->getTagBasicCategory(MicrosoftTag::Clarity, 1));
        self::assertTrue($uetOnly->isTagUsed(MicrosoftTag::Uet, 1));
        self::assertFalse($uetOnly->isTagUsed(MicrosoftTag::Clarity, 1));
    }

    public function testATagIsUsedWhenItsOwnFlagIsOn(): void
    {
        $settings = $this->settings(['uet_enabled' => '0', 'clarity_enabled' => '1']);

        self::assertFalse($settings->isTagUsed(MicrosoftTag::Uet, 1));
        self::assertTrue($settings->isTagUsed(MicrosoftTag::Clarity, 1));
        self::assertSame($settings->isUetEnabled(1), $settings->isTagUsed(MicrosoftTag::Uet, 1));
        self::assertSame($settings->isClarityEnabled(1), $settings->isTagUsed(MicrosoftTag::Clarity, 1));
    }

    /**
     * @param array<string, mixed> $fields each field of the group to its stored value
     */
    private function settings(array $fields): MicrosoftSettings
    {
        $values = [];
        foreach ($fields as $field => $value) {
            $values[MicrosoftSettings::XML_PATH_PREFIX . $field] = $value;
        }

        return new MicrosoftSettings(new ScopeConfigFake($values), new CategoryCodeGrammarFake());
    }
}
