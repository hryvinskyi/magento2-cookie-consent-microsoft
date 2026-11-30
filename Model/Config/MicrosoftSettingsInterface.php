<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Config;

/**
 * The Microsoft consent settings of a store view
 *
 * A value can reach the configuration without passing the settings form (the command line, a deployment file,
 * another scope), so nothing read here is trusted: each answer is one the storefront part accepts, whatever was
 * stored. A category code is only checked against the category-code grammar; a code the store no longer has is
 * answered as it is, and the storefront denies what is mapped to it.
 */
interface MicrosoftSettingsInterface
{
    /**
     * Whether the store tells Microsoft's tags the visitor's choice
     *
     * @param int $storeId
     * @return bool
     */
    public function isEnabled(int $storeId): bool;

    /**
     * Whether the store uses Microsoft's advertising tag (UET)
     *
     * @param int $storeId
     * @return bool
     */
    public function isUetEnabled(int $storeId): bool;

    /**
     * Whether the store uses Microsoft's session-analytics tag (Clarity)
     *
     * @param int $storeId
     * @return bool
     */
    public function isClarityEnabled(int $storeId): bool;

    /**
     * Whether the tags load at once and adapt (advanced) or wait for consent (basic)
     *
     * @param int $storeId
     * @return MicrosoftMode
     */
    public function getMode(int $storeId): MicrosoftMode;

    /**
     * The category that grants each consent key the two tags share
     *
     * The keys are `ad_storage` then `analytics_storage`, each answered as the code of its category.
     *
     * @param int $storeId
     * @return array{ad_storage: string, analytics_storage: string}
     */
    public function getMapping(int $storeId): array;

    /**
     * The code of the category that lets the tags load in the basic implementation
     *
     * @param int $storeId
     * @return string
     */
    public function getBasicCategory(int $storeId): string;

    /**
     * Whether one tag loads at once and adapts (advanced) or waits for consent (basic)
     *
     * The tag's own setting when it names one of the two implementations, otherwise the shared one.
     *
     * @param MicrosoftTag $tag
     * @param int $storeId
     * @return MicrosoftMode
     */
    public function getTagMode(MicrosoftTag $tag, int $storeId): MicrosoftMode;

    /**
     * The code of the category that lets one tag load in the basic implementation
     *
     * The tag's own setting when it is a category code, otherwise the shared category.
     *
     * @param MicrosoftTag $tag
     * @param int $storeId
     * @return string
     */
    public function getTagBasicCategory(MicrosoftTag $tag, int $storeId): string;

    /**
     * Whether the store uses one of Microsoft's tags
     *
     * @param MicrosoftTag $tag
     * @param int $storeId
     * @return bool
     */
    public function isTagUsed(MicrosoftTag $tag, int $storeId): bool;
}
