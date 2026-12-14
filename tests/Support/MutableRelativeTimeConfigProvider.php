<?php

declare(strict_types=1);

namespace Nowo\RelativeTimeBundle\Tests\Support;

use Nowo\RelativeTimeBundle\Settings\RelativeTimeConfig;
use Nowo\RelativeTimeBundle\Settings\RelativeTimeConfigProviderInterface;

/**
 * Host-style provider whose value changes while the container stays alive (REQ-RUNTIME-004 worker tests).
 */
final class MutableRelativeTimeConfigProvider implements RelativeTimeConfigProviderInterface
{
    public function __construct(
        public RelativeTimeConfig $config = new RelativeTimeConfig(),
    ) {
    }

    public function current(): RelativeTimeConfig
    {
        return $this->config;
    }
}
