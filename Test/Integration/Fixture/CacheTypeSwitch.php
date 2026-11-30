<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsentMicrosoft\Test\Integration\Fixture;

use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Switches a cache type on for one test, empty, and puts it back as it was found, emptied again
 *
 * A test that reads through a cache must not answer from what an earlier test or another setting left in it, and
 * nothing it cached may outlive it. The type's state is put back even when emptying it fails, in the constructor
 * as much as in restore().
 */
class CacheTypeSwitch
{
    /**
     * @var bool
     */
    private bool $wasEnabled;

    /**
     * @param string $type
     */
    public function __construct(private readonly string $type)
    {
        $this->wasEnabled = self::state()->isEnabled($type);
        self::state()->setEnabled($type, true);
        try {
            self::typeList()->cleanType($type);
        } catch (\Throwable $failure) {
            self::state()->setEnabled($type, $this->wasEnabled);
            throw $failure;
        }
    }

    /**
     * Empty the type and put its state back
     *
     * @return void
     */
    public function restore(): void
    {
        try {
            self::typeList()->cleanType($this->type);
        } finally {
            self::state()->setEnabled($this->type, $this->wasEnabled);
        }
    }

    /**
     * @return StateInterface
     */
    private static function state(): StateInterface
    {
        $state = Bootstrap::getObjectManager()->get(StateInterface::class);
        if (!$state instanceof StateInterface) {
            throw new \LogicException('The container does not resolve the cache state.');
        }

        return $state;
    }

    /**
     * @return TypeListInterface
     */
    private static function typeList(): TypeListInterface
    {
        $typeList = Bootstrap::getObjectManager()->get(TypeListInterface::class);
        if (!$typeList instanceof TypeListInterface) {
            throw new \LogicException('The container does not resolve the cache type list.');
        }

        return $typeList;
    }
}
