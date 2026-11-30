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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The slice the server prints for each set of saved settings is the one the shared slice vectors pin, which the
 * browser's tests hand to the part
 */
class SliceVectorTest extends TestCase
{
    private const VECTORS = __DIR__ . '/../../../_vectors/slice.json';

    /**
     * @param array<string, string> $settings
     * @param array<string, mixed> $slice
     */
    #[DataProvider('cases')]
    public function testTheSliceOfTheSavedSettingsIsThePinnedOne(array $settings, array $slice): void
    {
        $values = [];
        foreach ($settings as $field => $value) {
            $values[MicrosoftSettings::XML_PATH_PREFIX . $field] = $value;
        }
        $part = new MicrosoftSignalPart(
            new ConsentSettingsFake(),
            new MicrosoftSettings(new ScopeConfigFake($values), new CategoryCodeGrammarFake())
        );

        self::assertTrue($part->isActive(1));
        self::assertSame($slice, $part->config(1));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: array<string, mixed>}>
     */
    public static function cases(): array
    {
        $contents = file_get_contents(self::VECTORS);
        self::assertIsString($contents, 'The slice vectors cannot be read.');
        $vectors = json_decode($contents, true, 32, JSON_THROW_ON_ERROR);
        self::assertIsArray($vectors);
        self::assertIsArray($vectors['cases'] ?? null);

        $cases = [];
        foreach ($vectors['cases'] as $case) {
            self::assertIsArray($case);
            self::assertIsString($case['name'] ?? null);
            self::assertIsArray($case['settings'] ?? null);
            self::assertIsArray($case['slice'] ?? null);
            $settings = [];
            foreach ($case['settings'] as $field => $value) {
                self::assertIsString($field);
                self::assertIsString($value);
                $settings[$field] = $value;
            }
            $slice = [];
            foreach ($case['slice'] as $key => $value) {
                self::assertIsString($key);
                $slice[$key] = $value;
            }
            $cases[$case['name']] = [$settings, $slice];
        }
        self::assertNotEmpty($cases);

        return $cases;
    }
}
