<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\RuleSourceDescriptionFactoryInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettingsInterface;
use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftTag;
use Magento\Framework\Phrase;

/**
 * What the rules of one Microsoft tag do on a store view, in this module's words
 *
 * Off while Microsoft consent is off for the store view or the store does not use the tag. In an implementation
 * that holds the tag back the rules hold it back until the tag's category; in the other the tag loads with the page
 * and is told the visitor's choice through consent mode, and nothing is held back here, which the "How it works"
 * panel says too. The addresses are the rules' patterns in every state.
 */
class MicrosoftRulesDescription implements BlockingRuleSourceDescriptionInterface
{
    /**
     * @var MicrosoftTag
     */
    private readonly MicrosoftTag $tag;

    /**
     * @param MicrosoftSettingsInterface $settings
     * @param RuleSourceDescriptionFactoryInterface $descriptions
     * @param string $tag the value of the tag described
     * @throws \ValueError the tag is not one of Microsoft's two
     */
    public function __construct(
        private readonly MicrosoftSettingsInterface $settings,
        private readonly RuleSourceDescriptionFactoryInterface $descriptions,
        string $tag
    ) {
        $this->tag = MicrosoftTag::from($tag);
    }

    /**
     * @inheritDoc
     */
    public function describe(int $storeId): RuleSourceDescriptionInterface
    {
        $status = $this->status($storeId);

        return $this->descriptions->create(
            (string) $this->labels()[$this->tag->value],
            $status,
            $status->holdsBack() ? $this->settings->getTagBasicCategory($this->tag, $storeId) : '',
            $this->reason($status),
            array_map(static fn (array $rule): string => $rule[1], MicrosoftRules::RULES[$this->tag->value]),
            $this->howItWorks($status)
        );
    }

    /**
     * What each tag is called, by the tag's value
     *
     * @return array<string, Phrase>
     */
    private function labels(): array
    {
        return [
            MicrosoftTag::Uet->value => __('Microsoft Advertising'),
            MicrosoftTag::Clarity->value => __('Microsoft Clarity'),
        ];
    }

    /**
     * The "How it works" sentence of each tag that is not held back, by the tag's value
     *
     * @return array<string, Phrase>
     */
    private function howItWorksSentences(): array
    {
        return [
            MicrosoftTag::Uet->value => __(
                "Microsoft Advertising is not held back here: its tag loads with the page and consent mode tells it"
                . " the visitor's choice."
            ),
            MicrosoftTag::Clarity->value => __(
                "Microsoft Clarity is not held back here: its tag loads with the page and consent mode tells it"
                . " the visitor's choice."
            ),
        ];
    }

    /**
     * What the rules do on the store view
     *
     * @param int $storeId
     * @return RuleSourceStatus
     */
    private function status(int $storeId): RuleSourceStatus
    {
        if (!$this->settings->isEnabled($storeId) || !$this->settings->isTagUsed($this->tag, $storeId)) {
            return RuleSourceStatus::Off;
        }

        return $this->settings->getTagMode($this->tag, $storeId)->holdsTagsBack()
            ? RuleSourceStatus::HeldBack
            : RuleSourceStatus::PassedThrough;
    }

    /**
     * Why the rules do what they do; a tag that is held back needs no reason beyond its category
     *
     * @param RuleSourceStatus $status
     * @return string
     */
    private function reason(RuleSourceStatus $status): string
    {
        return match ($status) {
            RuleSourceStatus::HeldBack => '',
            RuleSourceStatus::PassedThrough => (string) __(
                'Loads on every page; consent mode tells it the choice. It is not held back here.'
            ),
            RuleSourceStatus::Off => (string) __('Switched off in Advanced settings'),
        };
    }

    /**
     * The sentence for the "How it works" panel; only a tag that is not held back needs one
     *
     * @param RuleSourceStatus $status
     * @return string
     */
    private function howItWorks(RuleSourceStatus $status): string
    {
        if ($status !== RuleSourceStatus::PassedThrough) {
            return '';
        }

        return (string) $this->howItWorksSentences()[$this->tag->value];
    }
}
