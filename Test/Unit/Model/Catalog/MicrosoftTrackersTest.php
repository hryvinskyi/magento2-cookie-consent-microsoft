<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsentMicrosoft\Model\Catalog\MicrosoftTrackers;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\CategoryCodeGrammarFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake\TrackerPatternFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * Microsoft's catalogue builds into valid entries through the core's factory: advertising items in marketing,
 * session-analytics items in statistics, none required, every one Microsoft's with its privacy statement
 */
class MicrosoftTrackersTest extends TestCase
{
    /**
     * @var list<KnownTrackerInterface>
     */
    private array $entries;

    protected function setUp(): void
    {
        $this->entries = (new MicrosoftTrackers(new KnownTrackerFactoryFake()))->trackers();
    }

    public function testItIsTheMicrosoftCatalogue(): void
    {
        $source = new MicrosoftTrackers(new KnownTrackerFactoryFake());

        self::assertSame('microsoft', $source->getCode());
        self::assertTrue((new CategoryCodeGrammarFake())->isValid($source->getCode()));
        self::assertSame('Microsoft', $source->getLabel());
    }

    public function testEveryEntryIsBuiltThroughTheFactoryAndSoIsValid(): void
    {
        self::assertNotEmpty($this->entries);
        self::assertTrue(array_is_list($this->entries));
    }

    public function testItHoldsTheAdvertisingAndSessionAnalyticsItems(): void
    {
        self::assertSame(
            [
                'cookie _uetsid' => 'marketing',
                'cookie _uetvid' => 'marketing',
                'cookie _uetmsclkid' => 'marketing',
                'local_storage _uetsid' => 'marketing',
                'local_storage _uetsid_exp' => 'marketing',
                'local_storage _uetvid' => 'marketing',
                'local_storage _uetvid_exp' => 'marketing',
                'local_storage _uetmsclkid' => 'marketing',
                'local_storage _uetmsclkid_exp' => 'marketing',
                'cookie _clck' => 'statistics',
                'cookie _clsk' => 'statistics',
                'session_storage _cltk' => 'statistics',
            ],
            $this->categoriesByKey()
        );
    }

    public function testNoEntryIsRequiredAndEveryOneIsMicrosoftsWithItsPrivacyStatement(): void
    {
        foreach ($this->entries as $entry) {
            self::assertFalse($entry->isRequired(), $entry->getPattern());
            self::assertSame('Microsoft', $entry->getProvider(), $entry->getPattern());
            self::assertSame(
                'https://privacy.microsoft.com/en-us/privacystatement',
                $entry->getProviderUrl(),
                $entry->getPattern()
            );
            self::assertNotSame('', $entry->getPurposePhrase(), $entry->getPattern());
            self::assertNotSame('', $entry->getRetentionPhrase(), $entry->getPattern());
        }
    }

    public function testAStoredCopyKeepsItsCookiesRetention(): void
    {
        $retentions = [];
        foreach ($this->entries as $entry) {
            $retentions[$entry->getStorageKind()->value . ' ' . $entry->getPattern()] = $entry->getRetentionPhrase();
        }

        foreach (['_uetsid' => '1 day', '_uetvid' => '13 months', '_uetmsclkid' => '90 days'] as $name => $retention) {
            self::assertSame($retention, $retentions['cookie ' . $name], $name);
            self::assertSame($retention, $retentions['local_storage ' . $name], $name);
            self::assertSame($retention, $retentions['local_storage ' . $name . '_exp'], $name);
        }
    }

    public function testNoTwoEntriesCanMatchTheSameNameOfTheSameKind(): void
    {
        $names = ['_uetsid', '_uetsid_exp', '_uetvid', '_uetvid_exp', '_uetmsclkid', '_uetmsclkid_exp', '_clck',
            '_clsk', '_cltk'];
        $patterns = new TrackerPatternFactoryFake();
        foreach (StorageKind::cases() as $kind) {
            foreach ($names as $name) {
                $matching = array_filter(
                    $this->entries,
                    static fn (KnownTrackerInterface $entry): bool => $entry->getStorageKind() === $kind
                        && $patterns->create($entry->getPattern())->matches($name)
                );
                self::assertLessThanOrEqual(1, count($matching), $kind->value . ' ' . $name);
            }
        }
    }

    /**
     * Each entry's category by its storage kind and pattern
     *
     * @return array<string, string>
     */
    private function categoriesByKey(): array
    {
        $byKey = [];
        foreach ($this->entries as $entry) {
            $byKey[$entry->getStorageKind()->value . ' ' . $entry->getPattern()] = $entry->getCategoryCode();
        }

        return $byKey;
    }
}
