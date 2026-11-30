<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Storefront;

use Hryvinskyi\CookieConsentMicrosoft\Model\Config\MicrosoftSettings;
use Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A storefront page through real dispatch carries the part in its runtime, and its settings document holds the
 * part's slice for the store's settings
 *
 * The consent core's cache type and the full-page cache are switched on and emptied for the test and put back as
 * they were, emptied again.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class SignalOnPageTest extends AbstractController
{
    private const CONSENT_CACHE_TYPE = 'hryvinskyi_cookie_consent';
    private const PAGE_CACHE_TYPE = 'full_page';
    private const CONSENT_ENABLED = 'hryvinskyi_cookie_consent/general/enabled';

    /** The core's runtime is an external file by default; this test reads the part in the page itself */
    private const CONSENT_DELIVERY = 'hryvinskyi_cookie_consent/runtime/delivery';
    private const SETTINGS = '#<script[^>]*\bid="hryvinskyi-cookie-consent-config"[^>]*>(.*?)</script>#s';

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $consentCache;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $pageCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consentCache = new CacheTypeSwitch(self::CONSENT_CACHE_TYPE);
        try {
            $this->pageCache = new CacheTypeSwitch(self::PAGE_CACHE_TYPE);
        } catch (\Throwable $failure) {
            $this->consentCache->restore();
            throw $failure;
        }
    }

    protected function tearDown(): void
    {
        try {
            $this->pageCache->restore();
        } finally {
            try {
                $this->consentCache->restore();
            } finally {
                parent::tearDown();
            }
        }
    }

    #[Config(self::CONSENT_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(self::CONSENT_DELIVERY, 'inline', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_CLARITY_ENABLED, '0', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(MicrosoftSettings::XML_PATH_AD_STORAGE_CATEGORY, 'statistics', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePagePrintsThePartAndItsSlice(): void
    {
        $this->dispatch('/');

        $head = $this->head();
        self::assertMatchesRegularExpression('#parts\[([\'"])signal-microsoft\1\]#', $head);
        if (preg_match(self::SETTINGS, $head, $match) !== 1) {
            self::fail('The head carries no runtime settings document.');
        }
        $document = json_decode($match[1], true, 64, JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        self::assertIsArray($document['parts'] ?? null);

        self::assertSame(
            [
                'uet' => true,
                'clarity' => false,
                'mapping' => ['ad_storage' => 'statistics', 'analytics_storage' => 'statistics'],
            ],
            $document['parts']['signal-microsoft'] ?? null
        );
    }

    /**
     * The head of the page the dispatch answered
     *
     * @return string
     */
    private function head(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        if (preg_match('#<head[^>]*>(.*)</head>#s', (string) $response->getBody(), $match) !== 1) {
            self::fail('The page has no head.');
        }

        return $match[1];
    }
}
