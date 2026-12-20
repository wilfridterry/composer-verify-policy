<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy;

use Composer\Plugin\Capability\CommandProvider as CommandProviderCapability;
use WilfridTerry\VerifyPolicy\Command\VerifyAttestationsCommand;

final class CommandProvider implements CommandProviderCapability
{
    public function getCommands(): array
    {
        return [new VerifyAttestationsCommand()];
    }
}
