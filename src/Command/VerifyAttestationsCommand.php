<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Command;

use Composer\Command\BaseCommand;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use WilfridTerry\VerifyPolicy\Lock\InvalidLockFile;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Lock\LockReader;

final class VerifyAttestationsCommand extends BaseCommand
{
    public const NAME = 'verify-attestations';

    public function __construct(private readonly LockReader $lockReader = new LockReader())
    {
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Lists the locked packages and the dist artifacts that will be verified.')
            ->addOption('no-dev', null, InputOption::VALUE_NONE, 'Skip packages from require-dev.')
            ->setHelp(<<<'HELP'
                The <info>%command.name%</info> command reads the project's composer.lock
                and lists every locked package with the dist artifact Composer installs.

                Attestation verification is not implemented yet.
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $locker = $this->requireComposer()->getLocker();
        if (!$locker->isLocked()) {
            $this->getIO()->writeError('<error>No composer.lock found. Run "composer update" first.</error>');

            return self::FAILURE;
        }

        try {
            $packages = $this->lockReader->read($locker->getLockData());
        } catch (InvalidLockFile $e) {
            $this->getIO()->writeError(\sprintf('<error>%s</error>', $e->getMessage()));

            return self::FAILURE;
        }

        if ($input->getOption('no-dev') === true) {
            $packages = array_values(array_filter($packages, static fn(LockedPackage $p): bool => !$p->dev));
        }

        $this->render($packages, $output);

        return self::SUCCESS;
    }

    /**
     * @param list<LockedPackage> $packages
     */
    private function render(array $packages, OutputInterface $output): void
    {
        $table = new Table($output);
        $table->setHeaders(['Package', 'Version', 'Dist type', 'Dist URL', 'Dist shasum']);
        foreach ($packages as $package) {
            $table->addRow([
                $package->name . ($package->dev ? ' <comment>(dev)</comment>' : ''),
                $package->version,
                $package->dist->type ?? '-',
                $package->dist->url ?? '-',
                $package->dist->shasum ?? '-',
            ]);
        }
        $table->render();
    }
}
