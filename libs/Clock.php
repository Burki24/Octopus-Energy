<?php

declare(strict_types=1);

namespace Burki24\Octopus;

trait Clock
{
    protected function getTime(): int
    {
        return time();
    }
}
