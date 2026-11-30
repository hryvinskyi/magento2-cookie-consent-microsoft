<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Unit\Fake;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Configuration values by path, the same for every scope, and every read with its scope
 */
class ScopeConfigFake implements ScopeConfigInterface
{
    /**
     * @var list<array{0: string, 1: string, 2: mixed}>
     */
    public array $reads = [];

    /**
     * @param array<string, mixed> $values each path to its value
     */
    public function __construct(private readonly array $values = [])
    {
    }

    /**
     * @param string $path
     * @param string $scopeType
     * @param null|int|string $scopeCode
     * @return mixed
     */
    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        $this->reads[] = [(string) $path, (string) $scopeType, $scopeCode];

        return $this->values[(string) $path] ?? null;
    }

    /**
     * @param string $path
     * @param string $scopeType
     * @param null|int|string $scopeCode
     * @return bool
     */
    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return (bool) $this->getValue($path, $scopeType, $scopeCode);
    }
}
