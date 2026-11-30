<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Model;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Microsoft's catalogue is in the container's catalogue pool: the store is offered Microsoft's trackers through the
 * real factory, and declaring them makes them reviewed catalogue trackers in the suggested categories
 *
 * The declarations are rolled back with the test's transaction, and the policy changes they announced are flushed
 * so that none waits in the shared instance for a later test.
 */
#[DbIsolation(true)]
class MicrosoftTrackersTest extends TestCase
{
    private const EXPECTED = [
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
    ];

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * The entries the running test is about to declare, none of which was declared before it: whatever of them
     * exists afterwards is the test's and is removed, whatever the outcome
     *
     * @var list<KnownTrackerInterface>
     */
    private array $offered = [];

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->offered = [];
    }

    protected function tearDown(): void
    {
        try {
            $this->removeOffered();
        } finally {
            $change = $this->objectManager->get(PolicyChangeInterface::class);
            self::assertInstanceOf(PolicyChangeInterface::class, $change);
            $change->flush();
        }
    }

    public function testMicrosoftsTrackersAreOfferedInTheCataloguesOrder(): void
    {
        self::assertSame(self::EXPECTED, $this->categoriesByKey($this->microsoft($this->useCase()->undeclared())));
    }

    public function testDeclaringThemMakesThemReviewedCatalogueTrackers(): void
    {
        $useCase = $this->useCase();
        $entries = $this->microsoft($useCase->undeclared());
        $this->offered = $entries;
        self::assertNotEmpty($entries, 'Microsoft\'s trackers are already declared in the installation.');

        $result = $useCase->declare($entries);

        self::assertSame($entries, $result->getDeclared());
        self::assertSame([], $result->getSkipped());
        self::assertSame([], $this->microsoft($useCase->undeclared()));

        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        foreach ($entries as $entry) {
            $tracker = $repository->find($entry->getStorageKind(), $entry->getPattern());
            self::assertNotNull($tracker, $entry->getPattern());
            self::assertSame($entry->getCategoryCode(), $tracker->getCategoryCode(), $entry->getPattern());
            self::assertSame('Microsoft', $tracker->getProvider());
            self::assertSame('https://privacy.microsoft.com/en-us/privacystatement', $tracker->getProviderUrl());
            self::assertSame(TrackerInterface::ORIGIN_CATALOG, $tracker->getOrigin());
            self::assertTrue($tracker->isReviewed());
            self::assertFalse($tracker->isRequired());
            self::assertSame($entry->getPurposePhrase(), $tracker->getPurposePhrase());
            self::assertSame($entry->getRetentionPhrase(), $tracker->getRetentionPhrase());
        }
    }

    /**
     * Removes the offered entries that were declared, so that none outlives the test
     *
     * @return void
     */
    private function removeOffered(): void
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);
        foreach ($this->offered as $entry) {
            $tracker = $repository->find($entry->getStorageKind(), $entry->getPattern());
            $id = $tracker?->getId();
            if ($id !== null) {
                $repository->deleteById($id);
            }
        }
    }

    private function useCase(): KnownTrackersInterface
    {
        $useCase = $this->objectManager->get(KnownTrackersInterface::class);
        self::assertInstanceOf(KnownTrackersInterface::class, $useCase);

        return $useCase;
    }

    /**
     * The entries Microsoft's catalogue contributed
     *
     * @param list<KnownTrackerInterface> $entries
     * @return list<KnownTrackerInterface>
     */
    private function microsoft(array $entries): array
    {
        return array_values(array_filter(
            $entries,
            static fn (KnownTrackerInterface $entry): bool => $entry->getProvider() === 'Microsoft'
        ));
    }

    /**
     * @param list<KnownTrackerInterface> $entries
     * @return array<string, string>
     */
    private function categoriesByKey(array $entries): array
    {
        $byKey = [];
        foreach ($entries as $entry) {
            $byKey[$entry->getStorageKind()->value . ' ' . $entry->getPattern()] = $entry->getCategoryCode();
        }

        return $byKey;
    }
}
