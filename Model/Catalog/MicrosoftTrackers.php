<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * The first-party cookies and storage keys Microsoft's tags write on a store's own domain
 *
 * What the advertising tag (UET) writes for conversion tracking and remarketing, and what the session-analytics tag
 * (Clarity) writes to tell visitors and visits apart. Advertising items suggest `marketing`, analytics items
 * `statistics`; none is required, because the store works without any of them. The advertising tag keeps a copy of
 * each of its three cookies in the browser's local storage, under the cookie's name and under that name followed by
 * `_exp`, which holds the copy's expiry. Items Microsoft writes on its own domains are not here: a store cannot
 * declare or remove them. Every name is exact, so no two entries can match the same item.
 */
class MicrosoftTrackers implements KnownTrackerSourceInterface
{
    public const CODE = 'microsoft';
    private const LABEL = 'Microsoft';
    private const PROVIDER = 'Microsoft';
    private const PROVIDER_URL = 'https://privacy.microsoft.com/en-us/privacystatement';
    private const STATISTICS = 'statistics';
    private const MARKETING = 'marketing';

    private const SESSION_COPY = 'Keeps a copy of the visit\'s identifier for Microsoft Advertising, for when the '
        . 'cookie cannot be kept.';
    private const VISITOR_COPY = 'Keeps a copy of the visitor\'s identifier for Microsoft Advertising, for when the '
        . 'cookie cannot be kept.';
    private const CLICK_COPY = 'Keeps a copy of the Microsoft Advertising click identifier, for when the cookie '
        . 'cannot be kept.';
    private const EXPIRY_COPY = 'Records when the stored copy expires.';

    private const ONE_DAY = '1 day';
    private const THIRTEEN_MONTHS = '13 months';
    private const NINETY_DAYS = '90 days';

    /**
     * The entries: pattern, storage kind, category code, purpose phrase, retention phrase
     *
     * @var list<array{0: string, 1: StorageKind, 2: string, 3: string, 4: string}>
     */
    private const TRACKERS = [
        [
            '_uetsid',
            StorageKind::Cookie,
            self::MARKETING,
            'Identifies a visit, for Microsoft Advertising conversion tracking.',
            self::ONE_DAY,
        ],
        [
            '_uetvid',
            StorageKind::Cookie,
            self::MARKETING,
            'Identifies the visitor, for Microsoft Advertising conversion tracking and remarketing.',
            self::THIRTEEN_MONTHS,
        ],
        [
            '_uetmsclkid',
            StorageKind::Cookie,
            self::MARKETING,
            'Keeps the identifier of a Microsoft Advertising click, to measure the conversions it leads to.',
            self::NINETY_DAYS,
        ],
        ['_uetsid', StorageKind::LocalStorage, self::MARKETING, self::SESSION_COPY, self::ONE_DAY],
        ['_uetsid_exp', StorageKind::LocalStorage, self::MARKETING, self::EXPIRY_COPY, self::ONE_DAY],
        ['_uetvid', StorageKind::LocalStorage, self::MARKETING, self::VISITOR_COPY, self::THIRTEEN_MONTHS],
        ['_uetvid_exp', StorageKind::LocalStorage, self::MARKETING, self::EXPIRY_COPY, self::THIRTEEN_MONTHS],
        ['_uetmsclkid', StorageKind::LocalStorage, self::MARKETING, self::CLICK_COPY, self::NINETY_DAYS],
        ['_uetmsclkid_exp', StorageKind::LocalStorage, self::MARKETING, self::EXPIRY_COPY, self::NINETY_DAYS],
        [
            '_clck',
            StorageKind::Cookie,
            self::STATISTICS,
            'Keeps the Clarity visitor identifier and preferences, to tell visitors apart across visits.',
            '1 year',
        ],
        [
            '_clsk',
            StorageKind::Cookie,
            self::STATISTICS,
            'Connects the page views of a visit into one Clarity session recording.',
            self::ONE_DAY,
        ],
        [
            '_cltk',
            StorageKind::SessionStorage,
            self::STATISTICS,
            'Keeps a random identifier of the browser tab, for Clarity session recordings.',
            'Until the tab is closed',
        ],
    ];

    /**
     * @param KnownTrackerFactoryInterface $factory
     */
    public function __construct(private readonly KnownTrackerFactoryInterface $factory)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return self::LABEL;
    }

    /**
     * @inheritDoc
     */
    public function trackers(): array
    {
        $entries = [];
        foreach (self::TRACKERS as [$pattern, $kind, $categoryCode, $purpose, $retention]) {
            $entries[] = $this->factory->create(
                $pattern,
                $kind,
                $categoryCode,
                self::PROVIDER,
                self::PROVIDER_URL,
                $purpose,
                $retention,
                false
            );
        }

        return $entries;
    }
}
