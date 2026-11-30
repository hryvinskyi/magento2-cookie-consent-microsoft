<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Model\Rule\MicrosoftRulesDescription;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\CategoryCodeGrammarFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\RuleSourceDescriptionFactoryFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each Microsoft tag's rule source says, in this module's words, that it holds its tag back in the tag's category,
 * passes it through, or does nothing
 */
class MicrosoftRulesDescriptionTest extends TestCase
{
    private const ON = ['enabled' => '1', 'uet_enabled' => '1', 'clarity_enabled' => '1'];

    /**
     * @param array<string, string> $fields
     */
    #[DataProvider('labels')]
    public function testItIsCalledAfterItsTag(string $tag, string $label, array $fields): void
    {
        self::assertSame($label, $this->description($tag, $fields)->describe(1)->getLabel());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, string>}>
     */
    public static function labels(): array
    {
        return [
            'advertising, on' => ['uet', 'Microsoft Advertising', self::ON],
            'session analytics, on' => ['clarity', 'Microsoft Clarity', self::ON],
            'advertising, nothing saved' => ['uet', 'Microsoft Advertising', []],
            'session analytics, nothing saved' => ['clarity', 'Microsoft Clarity', []],
        ];
    }

    /**
     * @param list<string> $addresses
     */
    #[DataProvider('tags')]
    public function testATagHeldBackNamesItsCategoryAndItsAddresses(string $tag, array $addresses): void
    {
        $description = $this->description(
            $tag,
            self::ON + ['mode' => 'basic', 'basic_category' => 'statistics', $tag . '_category' => 'advertising']
        )->describe(1);

        self::assertSame(RuleSourceStatus::HeldBack, $description->getStatus());
        self::assertSame('advertising', $description->getCategoryCode());
        self::assertSame($addresses, $description->getAddresses());
        self::assertSame('', $description->getHowItWorks());
    }

    public function testATagHeldBackInTheSharedCategoryWhenItHasNoneOfItsOwn(): void
    {
        $description = $this->description('uet', self::ON + ['mode' => 'basic', 'basic_category' => 'statistics'])
            ->describe(1);

        self::assertSame('statistics', $description->getCategoryCode());
    }

    /**
     * @param list<string> $addresses
     */
    #[DataProvider('tags')]
    public function testATagThatLoadsWithThePageIsPassedThroughWithoutACategory(string $tag, array $addresses): void
    {
        $description = $this->description($tag, self::ON + ['mode' => 'advanced', 'basic_category' => 'statistics'])
            ->describe(1);

        self::assertSame(RuleSourceStatus::PassedThrough, $description->getStatus());
        self::assertSame('', $description->getCategoryCode());
        self::assertSame(
            'Loads on every page; consent mode tells it the choice. It is not held back here.',
            $description->getReason()
        );
        self::assertSame($addresses, $description->getAddresses());
        self::assertNotSame('', $description->getHowItWorks());
    }

    public function testEachTagsOwnModeDecidesItsStateWhateverTheSharedModeIs(): void
    {
        $fields = self::ON + ['mode' => 'advanced', 'uet_mode' => 'basic'];

        self::assertSame(
            RuleSourceStatus::HeldBack,
            $this->description('uet', $fields)->describe(1)->getStatus()
        );
        self::assertSame(
            RuleSourceStatus::PassedThrough,
            $this->description('clarity', $fields)->describe(1)->getStatus()
        );
    }

    /**
     * @param array<string, string> $fields
     */
    #[DataProvider('switchedOff')]
    public function testASourceThatDoesNothingIsOffWithItsReason(string $tag, array $fields): void
    {
        $description = $this->description($tag, $fields)->describe(1);

        self::assertSame(RuleSourceStatus::Off, $description->getStatus());
        self::assertSame('', $description->getCategoryCode());
        self::assertSame('Switched off in Advanced settings', $description->getReason());
        self::assertSame('', $description->getHowItWorks());
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function switchedOff(): array
    {
        return [
            'advertising, Microsoft consent off' => [
                'uet',
                ['enabled' => '0', 'uet_enabled' => '1', 'mode' => 'basic'],
            ],
            'session analytics, Microsoft consent off' => [
                'clarity',
                ['enabled' => '0', 'clarity_enabled' => '1', 'mode' => 'basic'],
            ],
            'advertising, tag not used' => ['uet', ['enabled' => '1', 'uet_enabled' => '0', 'mode' => 'basic']],
            'session analytics, tag not used' => [
                'clarity',
                ['enabled' => '1', 'clarity_enabled' => '0', 'mode' => 'basic'],
            ],
            'nothing saved' => ['uet', []],
        ];
    }

    public function testATagOutsideTheTwoIsRefusedAtConstruction(): void
    {
        $this->expectException(\ValueError::class);

        $this->description('pixel', []);
    }

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function tags(): array
    {
        return [
            'advertising' => ['uet', ['bat.bing.com', 'bat.bing.com/bat.js']],
            'session analytics' => [
                'clarity',
                ['www.clarity.ms/tag/', 'scripts.clarity.ms', 'clarity.ms/tag/'],
            ],
        ];
    }

    /**
     * @param string $tag
     * @param array<string, string> $fields each field of the group to its stored value
     */
    private function description(string $tag, array $fields): MicrosoftRulesDescription
    {
        $values = [];
        foreach ($fields as $field => $value) {
            $values[MicrosoftSettings::XML_PATH_PREFIX . $field] = $value;
        }

        return new MicrosoftRulesDescription(
            new MicrosoftSettings(new ScopeConfigFake($values), new CategoryCodeGrammarFake()),
            new RuleSourceDescriptionFactoryFake(),
            $tag
        );
    }
}
