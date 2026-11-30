<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Config;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the Microsoft consent settings of a store view, each value that no form checked replaced by its default
 *
 * A category code outside the category-code grammar reads as the default code of its setting; a mode that is not
 * one of the two reads as advanced. Values are trimmed before they are checked. A tag's own mode and category,
 * when empty or not valid, read as the shared mode and the shared category.
 */
class MicrosoftSettings implements MicrosoftSettingsInterface
{
    public const XML_PATH_PREFIX = 'hryvinskyi_cookie_consent/microsoft/';
    public const XML_PATH_ENABLED = self::XML_PATH_PREFIX . 'enabled';
    public const XML_PATH_UET_ENABLED = self::XML_PATH_PREFIX . 'uet_enabled';
    public const XML_PATH_CLARITY_ENABLED = self::XML_PATH_PREFIX . 'clarity_enabled';
    public const XML_PATH_MODE = self::XML_PATH_PREFIX . 'mode';
    public const XML_PATH_BASIC_CATEGORY = self::XML_PATH_PREFIX . 'basic_category';
    public const XML_PATH_UET_MODE = self::XML_PATH_PREFIX . 'uet_mode';
    public const XML_PATH_UET_CATEGORY = self::XML_PATH_PREFIX . 'uet_category';
    public const XML_PATH_CLARITY_MODE = self::XML_PATH_PREFIX . 'clarity_mode';
    public const XML_PATH_CLARITY_CATEGORY = self::XML_PATH_PREFIX . 'clarity_category';

    public const XML_PATH_AD_STORAGE_CATEGORY = self::XML_PATH_PREFIX . 'ad_storage_category';
    public const XML_PATH_ANALYTICS_STORAGE_CATEGORY = self::XML_PATH_PREFIX . 'analytics_storage_category';

    /**
     * Both consent keys the two tags share, in the order the storefront part lists them, to the category each maps
     * to by default
     */
    public const MAPPING_DEFAULTS = [
        'ad_storage' => 'marketing',
        'analytics_storage' => 'statistics',
    ];

    public const DEFAULT_BASIC_CATEGORY = 'marketing';

    /**
     * The path of each tag's own implementation, by the tag's value
     */
    private const TAG_MODE_PATHS = [
        'uet' => self::XML_PATH_UET_MODE,
        'clarity' => self::XML_PATH_CLARITY_MODE,
    ];

    /**
     * The path of each tag's own hold-back category, by the tag's value
     */
    private const TAG_CATEGORY_PATHS = [
        'uet' => self::XML_PATH_UET_CATEGORY,
        'clarity' => self::XML_PATH_CLARITY_CATEGORY,
    ];

    /**
     * The path of each tag's "the store uses it" flag, by the tag's value
     */
    private const TAG_USED_PATHS = [
        'uet' => self::XML_PATH_UET_ENABLED,
        'clarity' => self::XML_PATH_CLARITY_ENABLED,
    ];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param CategoryCodeGrammarInterface $grammar
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CategoryCodeGrammarInterface $grammar
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->flag(self::XML_PATH_ENABLED, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function isUetEnabled(int $storeId): bool
    {
        return $this->flag(self::XML_PATH_UET_ENABLED, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function isClarityEnabled(int $storeId): bool
    {
        return $this->flag(self::XML_PATH_CLARITY_ENABLED, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getMode(int $storeId): MicrosoftMode
    {
        return MicrosoftMode::tryFrom($this->text(self::XML_PATH_MODE, $storeId)) ?? MicrosoftMode::Advanced;
    }

    /**
     * @inheritDoc
     */
    public function getMapping(int $storeId): array
    {
        return [
            'ad_storage' => $this->categoryCode(
                self::XML_PATH_AD_STORAGE_CATEGORY,
                $storeId,
                self::MAPPING_DEFAULTS['ad_storage']
            ),
            'analytics_storage' => $this->categoryCode(
                self::XML_PATH_ANALYTICS_STORAGE_CATEGORY,
                $storeId,
                self::MAPPING_DEFAULTS['analytics_storage']
            ),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBasicCategory(int $storeId): string
    {
        return $this->categoryCode(self::XML_PATH_BASIC_CATEGORY, $storeId, self::DEFAULT_BASIC_CATEGORY);
    }

    /**
     * @inheritDoc
     */
    public function getTagMode(MicrosoftTag $tag, int $storeId): MicrosoftMode
    {
        return MicrosoftMode::tryFrom($this->text(self::TAG_MODE_PATHS[$tag->value], $storeId))
            ?? $this->getMode($storeId);
    }

    /**
     * @inheritDoc
     */
    public function getTagBasicCategory(MicrosoftTag $tag, int $storeId): string
    {
        $code = $this->text(self::TAG_CATEGORY_PATHS[$tag->value], $storeId);

        return $this->grammar->isValid($code) ? $code : $this->getBasicCategory($storeId);
    }

    /**
     * @inheritDoc
     */
    public function isTagUsed(MicrosoftTag $tag, int $storeId): bool
    {
        return $this->flag(self::TAG_USED_PATHS[$tag->value], $storeId);
    }

    /**
     * A category code setting, its default when the stored value is not in the category-code grammar
     *
     * @param string $path
     * @param int $storeId
     * @param string $default
     * @return string
     */
    private function categoryCode(string $path, int $storeId, string $default): string
    {
        $code = $this->text($path, $storeId);

        return $this->grammar->isValid($code) ? $code : $default;
    }

    /**
     * A text setting of the store view, trimmed; empty when nothing or no text is stored
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function text(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * A yes/no setting of the store view
     *
     * @param string $path
     * @param int $storeId
     * @return bool
     */
    private function flag(string $path, int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
