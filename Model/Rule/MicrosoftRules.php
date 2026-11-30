<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettingsInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftTag;

/**
 * Holds one Microsoft tag's scripts back behind its category, in the implementation of consent mode that holds
 * tags back only
 *
 * One source serves one tag, the advertising tag or the session-analytics tag, so the two are separate rows with a
 * code each. In the advanced implementation the tag loads with the page and consent mode governs what it does, so
 * this source contributes nothing; it contributes nothing either while Microsoft consent is off for the store or
 * the store does not use the tag. In the basic one every rule gates the category the store names for the tag. The
 * rules hold the scripts that load the tag: the advertising tag's script and the inline loader that requests it, or
 * the session-analytics tag's loader and its library, and that loader's inline form. A host that also serves what no
 * consent governs (the vendors' sign-in and dashboard pages, the endpoints the tags send data to, which are not
 * scripts) is not here, because a rule on it would hold those back as well.
 *
 * What the source does on a store view, in words a merchant reads, is the description's it is given.
 */
class MicrosoftRules implements BlockingRuleSourceInterface, BlockingRuleSourceDescriptionInterface
{
    public const CODE_PREFIX = 'microsoft_';

    /**
     * The rules by the tag they hold back: target, pattern, label phrase
     *
     * @var array<string, list<array{0: RuleTarget, 1: string, 2: string}>>
     */
    public const RULES = [
        'uet' => [
            [RuleTarget::ScriptSrc, 'bat.bing.com', 'Microsoft Advertising tag'],
            [RuleTarget::ScriptInline, 'bat.bing.com/bat.js', 'Microsoft Advertising tag loader'],
        ],
        'clarity' => [
            [RuleTarget::ScriptSrc, 'www.clarity.ms/tag/', 'Microsoft Clarity tag'],
            [RuleTarget::ScriptSrc, 'scripts.clarity.ms', 'Microsoft Clarity library'],
            [RuleTarget::ScriptInline, 'clarity.ms/tag/', 'Microsoft Clarity tag loader'],
        ],
    ];

    /**
     * @var MicrosoftTag
     */
    private readonly MicrosoftTag $tag;

    /**
     * @param MicrosoftSettingsInterface $settings
     * @param RulePatternFactoryInterface $patterns
     * @param BlockingRuleDataFactoryInterface $rules
     * @param BlockingRuleSourceDescriptionInterface $description
     * @param string $tag the value of the tag this source serves
     * @throws \ValueError the tag is not one of Microsoft's two
     */
    public function __construct(
        private readonly MicrosoftSettingsInterface $settings,
        private readonly RulePatternFactoryInterface $patterns,
        private readonly BlockingRuleDataFactoryInterface $rules,
        private readonly BlockingRuleSourceDescriptionInterface $description,
        string $tag
    ) {
        $this->tag = MicrosoftTag::from($tag);
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE_PREFIX . $this->tag->value;
    }

    /**
     * @inheritDoc
     */
    public function rules(int $storeId): array
    {
        if (!$this->settings->isEnabled($storeId)
            || !$this->settings->isTagUsed($this->tag, $storeId)
            || !$this->settings->getTagMode($this->tag, $storeId)->holdsTagsBack()
        ) {
            return [];
        }

        $categoryCode = $this->settings->getTagBasicCategory($this->tag, $storeId);
        $rules = [];
        foreach (self::RULES[$this->tag->value] as [$target, $pattern, $label]) {
            $rules[] = $this->rules->create($this->patterns->create($target, $pattern), $categoryCode, $label);
        }

        return $rules;
    }

    /**
     * @inheritDoc
     */
    public function describe(int $storeId): RuleSourceDescriptionInterface
    {
        return $this->description->describe($storeId);
    }
}
