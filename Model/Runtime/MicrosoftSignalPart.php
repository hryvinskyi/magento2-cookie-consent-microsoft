<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettingsInterface;

/**
 * The runtime part that tells Microsoft's advertising and session-analytics tags the visitor's choice, and its
 * settings slice
 *
 * On the page whenever consent is managed and Microsoft consent is on for the store, in both implementations: the
 * basic one holds the tags back as well, but they are still told the consent once they load. The slice is exactly
 * the three keys the part accepts — which tags the store uses and the category each of the two consent keys maps
 * to — read from the store's settings alone, so the page cache may share it. A store that uses neither tag still
 * gets a valid slice; the part then registers nothing.
 */
class MicrosoftSignalPart implements RuntimePartInterface
{
    public const CODE = 'signal-microsoft';
    public const FILE_ID = 'Hryvinskyi_CookieConsentMicrosoft::js/runtime/signal-microsoft.js';

    /**
     * @param ConsentSettingsInterface $consentSettings
     * @param MicrosoftSettingsInterface $settings
     */
    public function __construct(
        private readonly ConsentSettingsInterface $consentSettings,
        private readonly MicrosoftSettingsInterface $settings
    ) {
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
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * @inheritDoc
     */
    public function isActive(int $storeId): bool
    {
        return $this->consentSettings->isEnabled($storeId) && $this->settings->isEnabled($storeId);
    }

    /**
     * @inheritDoc
     *
     * @return array{uet: bool, clarity: bool, mapping: array{ad_storage: string, analytics_storage: string}}
     */
    public function config(int $storeId): array
    {
        return [
            'uet' => $this->settings->isUetEnabled($storeId),
            'clarity' => $this->settings->isClarityEnabled($storeId),
            'mapping' => $this->settings->getMapping($storeId),
        ];
    }
}
