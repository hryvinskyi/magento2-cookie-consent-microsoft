<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Model\Rule\MicrosoftRules;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\CategoryCodeGrammarFake;
use Hryvinskyi\CookieConsentMicrosoft\Model\Rule\MicrosoftRulesDescription;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\RuleSourceDescriptionFactoryFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each Microsoft tag has a rule source of its own: it holds the tag back behind the tag's category when the tag is
 * used and in the implementation that holds tags back, and nothing while Microsoft consent is off
 */
class MicrosoftRulesTest extends TestCase
{
    private const BASIC = ['enabled' => '1', 'mode' => 'basic', 'uet_enabled' => '1', 'clarity_enabled' => '1'];

    private const UET_RULES = [
        ['script_src', 'bat.bing.com', 'Microsoft Advertising tag'],
        ['script_inline', 'bat.bing.com/bat.js', 'Microsoft Advertising tag loader'],
    ];

    private const CLARITY_RULES = [
        ['script_src', 'www.clarity.ms/tag/', 'Microsoft Clarity tag'],
        ['script_src', 'scripts.clarity.ms', 'Microsoft Clarity library'],
        ['script_inline', 'clarity.ms/tag/', 'Microsoft Clarity tag loader'],
    ];

    public function testEachSourceHasACodeOfItsOwnInTheCategoryCodeGrammar(): void
    {
        $uet = $this->source([], 'uet')->getCode();
        $clarity = $this->source([], 'clarity')->getCode();

        self::assertSame('microsoft_uet', $uet);
        self::assertSame('microsoft_clarity', $clarity);
        self::assertTrue((new CategoryCodeGrammarFake())->isValid($uet));
        self::assertTrue((new CategoryCodeGrammarFake())->isValid($clarity));
    }

    public function testATagOutsideTheTwoIsRefusedAtConstruction(): void
    {
        $this->expectException(\ValueError::class);

        $this->source([], 'pixel');
    }

    public function testInTheBasicImplementationEachSourceHoldsItsTagBackBehindTheConfiguredCategory(): void
    {
        $fields = self::BASIC + ['basic_category' => 'statistics'];

        self::assertSame(
            $this->withCategory(self::UET_RULES, 'statistics'),
            $this->summary($this->source($fields, 'uet')->rules(1))
        );
        self::assertSame(
            $this->withCategory(self::CLARITY_RULES, 'statistics'),
            $this->summary($this->source($fields, 'clarity')->rules(1))
        );
    }

    public function testASourceHoldsBackOnlyItsOwnTagAndOnlyWhileTheStoreUsesIt(): void
    {
        $uetOnly = array_merge(self::BASIC, ['clarity_enabled' => '0']);
        $clarityOnly = array_merge(self::BASIC, ['uet_enabled' => '0']);
        $neither = array_merge(self::BASIC, ['uet_enabled' => '0', 'clarity_enabled' => '0']);

        self::assertSame(['bat.bing.com', 'bat.bing.com/bat.js'], array_column($this->summary(
            $this->source($uetOnly, 'uet')->rules(1)
        ), 1));
        self::assertSame([], $this->source($uetOnly, 'clarity')->rules(1));
        self::assertSame(
            ['www.clarity.ms/tag/', 'scripts.clarity.ms', 'clarity.ms/tag/'],
            array_column($this->summary($this->source($clarityOnly, 'clarity')->rules(1)), 1)
        );
        self::assertSame([], $this->source($clarityOnly, 'uet')->rules(1));
        self::assertSame([], $this->source($neither, 'uet')->rules(1));
        self::assertSame([], $this->source($neither, 'clarity')->rules(1));
    }

    public function testATagHeldBackInItsOwnModeIsTheOnlyOneHeldBackWhileTheSharedModeIsAdvanced(): void
    {
        $fields = ['enabled' => '1', 'mode' => 'advanced', 'uet_enabled' => '1', 'clarity_enabled' => '1',
            'uet_mode' => 'basic'];

        self::assertSame(
            $this->withCategory(self::UET_RULES, 'marketing'),
            $this->summary($this->source($fields, 'uet')->rules(1))
        );
        self::assertSame([], $this->source($fields, 'clarity')->rules(1));
    }

    public function testATagAdvancedInItsOwnModeIsNotHeldBackWhileTheSharedModeIsBasic(): void
    {
        $fields = self::BASIC + ['clarity_mode' => 'advanced'];

        self::assertNotSame([], $this->source($fields, 'uet')->rules(1));
        self::assertSame([], $this->source($fields, 'clarity')->rules(1));
    }

    public function testEachTagHasItsOwnCategoryAndTheSharedOneIsTheFallback(): void
    {
        $fields = self::BASIC + ['basic_category' => 'statistics', 'uet_category' => 'advertising'];

        self::assertSame(
            ['advertising'],
            array_values(array_unique($this->categories($this->source($fields, 'uet')->rules(1))))
        );
        self::assertSame(
            ['statistics'],
            array_values(array_unique($this->categories($this->source($fields, 'clarity')->rules(1))))
        );
    }

    /**
     * @param array<string, string> $fields
     * @param list<array{0: string, 1: string, 2: string, 3: string}> $expected
     */
    #[DataProvider('storesThatNeverTouchedThePerTagSettings')]
    public function testWithThePerTagSettingsEmptyTheTwoSourcesHoldBackWhatTheSingleSourceDid(
        array $fields,
        array $expected
    ): void {
        $union = array_merge(
            $this->source($fields, 'uet')->rules(1),
            $this->source($fields, 'clarity')->rules(1)
        );

        self::assertSame($expected, $this->summary($union));
    }

    /**
     * Every combination of the shared settings, with what the single source held back for it
     *
     * @return array<string, array{0: array<string, string>, 1: list<array<int, string>>}>
     */
    public static function storesThatNeverTouchedThePerTagSettings(): array
    {
        $flags = ['0', '1'];
        $modes = [null, 'advanced', 'basic', 'strict'];
        $categories = [null, 'statistics', 'Not A Code'];
        $cases = [];
        for ($i = 0; $i < 2 * 2 * 2 * 4 * 3; $i++) {
            $enabled = $flags[intdiv($i, 48) % 2];
            $uet = $flags[intdiv($i, 24) % 2];
            $clarity = $flags[intdiv($i, 12) % 2];
            $mode = $modes[intdiv($i, 3) % 4];
            $category = $categories[$i % 3];

            $fields = ['enabled' => $enabled, 'uet_enabled' => $uet, 'clarity_enabled' => $clarity];
            if ($mode !== null) {
                $fields['mode'] = $mode;
            }
            if ($category !== null) {
                $fields['basic_category'] = $category;
            }
            $name = sprintf(
                'enabled %s, uet %s, clarity %s, mode %s, category %s',
                $enabled,
                $uet,
                $clarity,
                $mode ?? 'unset',
                $category ?? 'unset'
            );
            $cases[$name] = [$fields, self::singleSourceRules($fields)];
        }

        return $cases;
    }

    /**
     * What the single source this adapter had held back: the used tags' rules in the shared category, in the basic
     * implementation, while Microsoft consent is on
     *
     * @param array<string, string> $fields
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private static function singleSourceRules(array $fields): array
    {
        if ($fields['enabled'] !== '1' || ($fields['mode'] ?? '') !== 'basic') {
            return [];
        }
        $code = ($fields['basic_category'] ?? '') === 'statistics' ? 'statistics' : 'marketing';
        $held = [];
        if ($fields['uet_enabled'] === '1') {
            $held = self::UET_RULES;
        }
        if ($fields['clarity_enabled'] === '1') {
            $held = array_merge($held, self::CLARITY_RULES);
        }

        return array_map(
            static fn (array $rule): array => [$rule[0], $rule[1], $code, $rule[2]],
            $held
        );
    }

    public function testTheRulesRecogniseTheScriptsAndLoadersTheTagsPublish(): void
    {
        $rules = $this->bothSources(self::BASIC);
        [$uet, $uetLoader, $clarity, $library, $clarityLoader] = $rules;

        self::assertTrue($uet->getPattern()->matches('https://bat.bing.com/bat.js'));
        self::assertTrue($uet->getPattern()->matches('//bat.bing.com/bat.js'));
        self::assertTrue($uetLoader->getPattern()->matches(
            '(function(w,d,t,r,u){var f,n,i;w[u]=w[u]||[],f=function(){var o={ti:"123"};o.q=w[u],'
            . 'w[u]=new UET(o),w[u].push("pageLoad")},n=d.createElement(t),n.src=r,n.async=1,'
            . 'i=d.getElementsByTagName(t)[0],i.parentNode.insertBefore(n,i)})'
            . '(window,document,"script","//bat.bing.com/bat.js","uetq");'
        ));
        self::assertTrue($clarity->getPattern()->matches('https://www.clarity.ms/tag/abc123xyz'));
        self::assertTrue($library->getPattern()->matches('https://scripts.clarity.ms/0.8.77/clarity.js'));
        self::assertTrue($clarityLoader->getPattern()->matches(
            '(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};'
            . 't=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;'
            . 'y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})'
            . '(window, document, "clarity", "script", "abc123xyz");'
        ));
    }

    public function testNoRuleHoldsBackWhatTheVendorsShareWithOtherProducts(): void
    {
        $rules = $this->bothSources(self::BASIC);
        $scripts = [
            'https://www.bing.com/search',
            'https://c.bing.com/c.gif',
            'https://bat.bing.net/action/0',
            'https://clarity.microsoft.com/',
            'https://www.clarity.ms/collect',
            'https://c.clarity.ms/c.gif',
            'https://ui.ads.microsoft.com/app.js',
        ];
        foreach ($rules as $rule) {
            foreach ($scripts as $script) {
                self::assertFalse($rule->getPattern()->matches($script), $rule->getLabel() . ' ' . $script);
            }
        }
    }

    public function testTheDefaultCategoryIsMarketingAndABrokenOneReadsAsIt(): void
    {
        $default = $this->bothSources(self::BASIC);
        $broken = $this->bothSources(self::BASIC + ['basic_category' => 'Not A Code']);
        $brokenOwn = $this->bothSources(self::BASIC + ['uet_category' => 'Not A Code', 'clarity_category' => 'X Y']);

        self::assertSame(['marketing'], array_values(array_unique($this->categories($default))));
        self::assertSame(['marketing'], array_values(array_unique($this->categories($broken))));
        self::assertSame(['marketing'], array_values(array_unique($this->categories($brokenOwn))));
    }

    /**
     * @param array<string, string> $fields
     */
    #[DataProvider('noRules')]
    public function testNoRuleIsReturnedOutsideTheBasicImplementationOrWhileOff(array $fields): void
    {
        self::assertSame([], $this->bothSources($fields));
    }

    /**
     * @return array<string, array{0: array<string, string>}>
     */
    public static function noRules(): array
    {
        $tags = ['uet_enabled' => '1', 'clarity_enabled' => '1'];

        return [
            'advanced' => [['enabled' => '1', 'mode' => 'advanced'] + $tags],
            'no mode saved' => [['enabled' => '1'] + $tags],
            'an unknown mode' => [['enabled' => '1', 'mode' => 'strict'] + $tags],
            'basic but off' => [['enabled' => '0', 'mode' => 'basic'] + $tags],
            'nothing saved' => [[]],
        ];
    }

    /**
     * @param array<string, string> $fields each field of the group to its stored value
     */
    private function source(array $fields, string $tag): MicrosoftRules
    {
        $values = [];
        foreach ($fields as $field => $value) {
            $values[MicrosoftSettings::XML_PATH_PREFIX . $field] = $value;
        }
        $settings = new MicrosoftSettings(new ScopeConfigFake($values), new CategoryCodeGrammarFake());

        return new MicrosoftRules(
            $settings,
            new RulePatternFactoryFake(),
            new BlockingRuleDataFactoryFake(),
            new MicrosoftRulesDescription($settings, new RuleSourceDescriptionFactoryFake(), $tag),
            $tag
        );
    }

    /**
     * The rules of both sources, the advertising tag's first, as the pool reads them
     *
     * @param array<string, string> $fields
     * @return list<BlockingRuleDataInterface>
     */
    private function bothSources(array $fields): array
    {
        return array_merge($this->source($fields, 'uet')->rules(1), $this->source($fields, 'clarity')->rules(1));
    }

    /**
     * Rules with the category they are held back behind
     *
     * @param list<array{0: string, 1: string, 2: string}> $rules
     * @param string $category
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private function withCategory(array $rules, string $category): array
    {
        return array_map(
            static fn (array $rule): array => [$rule[0], $rule[1], $category, $rule[2]],
            $rules
        );
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private function summary(array $rules): array
    {
        return array_map(
            static fn (BlockingRuleDataInterface $rule): array => [
                $rule->getPattern()->getTarget()->value,
                $rule->getPattern()->getValue(),
                $rule->getCategoryCode(),
                $rule->getLabel(),
            ],
            $rules
        );
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<string>
     */
    private function categories(array $rules): array
    {
        return array_map(static fn (BlockingRuleDataInterface $rule): string => $rule->getCategoryCode(), $rules);
    }
}
