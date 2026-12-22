<?php

namespace Xolli\ModBisect\Support;

use RuntimeException;

/**
 * Thrown by the search when it reaches a test it has no result for yet.
 */
class NeedsTest extends RuntimeException
{
    /**
     * @param  list<string>  $enabled
     */
    public function __construct(public readonly array $enabled, public readonly string $key, public readonly int $candidates)
    {
        parent::__construct('A test is needed.');
    }
}
