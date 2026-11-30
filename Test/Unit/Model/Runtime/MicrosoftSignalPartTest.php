<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Model\Runtime\MicrosoftSignalPart;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\CategoryCodeGrammarFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\ScopeConfigFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The part names its own file, is on the page when consent is managed and Microsoft consent is on — in both
 * implementations — and its slice is read from the asked store's settings alone
 */
class MicrosoftSignalPartTest extends TestCase
{
    public function testItIsTheMicrosoftSignalFileOfThisModule(): void
    {
        $part = $this->part([], []);

        self::assertSame('signal-microsoft', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsentMicrosoft::js/runtime/signal-microsoft.js', $part->getFileId());
    }

    /**
     * @param list<int> $coreOffIn
     * @param array<string, string> $values
     */
    #[DataProvider('activity')]
    public function testItIsOnThePageOnlyWhenTheCoreAndTheAdapterAreOn(
        array $coreOffIn,
        array $values,
        bool $active
    ): void {
        self::assertSame($active, $this->part($coreOffIn, $values)->isActive(3));
    }

    /**
     * @return array<string, array{0: list<int>, 1: array<string, string>, 2: bool}>
     */
    public static function activity(): array
    {
        $on = [MicrosoftSettings::XML_PATH_ENABLED => '1'];
        $noTag = [MicrosoftSettings::XML_PATH_UET_ENABLED => '0', MicrosoftSettings::XML_PATH_CLARITY_ENABLED => '0'];

        return [
            'both on, advanced' => [[], $on + [MicrosoftSettings::XML_PATH_MODE => 'advanced'], true],
            'both on, basic' => [[], $on + [MicrosoftSettings::XML_PATH_MODE => 'basic'], true],
            'both on, neither tag used' => [[], $on + $noTag, true],
            'the adapter off' => [[], [MicrosoftSettings::XML_PATH_ENABLED => '0'], false],
            'the adapter never saved' => [[], [], false],
            'the core off for the store' => [[3], $on, false],
            'the core off for another store' => [[4], $on, true],
        ];
    }

    public function testTheSliceHoldsTheThreeKeysInTheirOrder(): void
    {
        self::assertSame(['uet', 'clarity', 'mapping'], array_keys($this->part([], [])->config(1)));
        self::assertSame(
            ['ad_storage', 'analytics_storage'],
            array_keys($this->part([], [])->config(1)['mapping'])
        );
    }

    public function testTheSliceIsReadFromTheAskedStoreViewOnly(): void
    {
        $scopeConfig = new ScopeConfigFake([MicrosoftSettings::XML_PATH_ENABLED => '1']);
        $part = new MicrosoftSignalPart(
            new ConsentSettingsFake(),
            new MicrosoftSettings($scopeConfig, new CategoryCodeGrammarFake())
        );

        $part->config(7);

        self::assertNotEmpty($scopeConfig->reads);
        foreach ($scopeConfig->reads as [$path, $scope, $code]) {
            self::assertStringStartsWith(MicrosoftSettings::XML_PATH_PREFIX, $path);
            self::assertSame([ScopeInterface::SCOPE_STORE, 7], [$scope, $code], $path);
        }
    }

    /**
     * @param list<int> $coreOffIn
     * @param array<string, string> $values
     */
    private function part(array $coreOffIn, array $values): MicrosoftSignalPart
    {
        return new MicrosoftSignalPart(
            new ConsentSettingsFake($coreOffIn),
            new MicrosoftSettings(new ScopeConfigFake($values), new CategoryCodeGrammarFake())
        );
    }
}
