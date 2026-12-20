<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Tests;

use Composer\Plugin\Capability\CommandProvider as CommandProviderCapability;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WilfridTerry\VerifyPolicy\Command\VerifyAttestationsCommand;
use WilfridTerry\VerifyPolicy\CommandProvider;
use WilfridTerry\VerifyPolicy\Plugin;

#[CoversClass(Plugin::class)]
#[CoversClass(CommandProvider::class)]
final class PluginTest extends TestCase
{
    public function testExposesCommandProviderCapability(): void
    {
        self::assertSame(
            [CommandProviderCapability::class => CommandProvider::class],
            (new Plugin())->getCapabilities(),
        );
    }

    public function testCommandProviderRegistersVerifyAttestationsCommand(): void
    {
        $commands = (new CommandProvider())->getCommands();

        self::assertCount(1, $commands);
        self::assertInstanceOf(VerifyAttestationsCommand::class, $commands[0]);
        self::assertSame('verify-attestations', $commands[0]->getName());
    }
}
