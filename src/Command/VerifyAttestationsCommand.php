<?php

declare(strict_types=1);

namespace WilfridTerry\VerifyPolicy\Command;

use Composer\Command\BaseCommand;
use Composer\Composer;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use WilfridTerry\VerifyPolicy\Artifact\DistDownloader;
use WilfridTerry\VerifyPolicy\Attestation\PackageVerifier;
use WilfridTerry\VerifyPolicy\Attestation\ThePhpFoundationVerifier;
use WilfridTerry\VerifyPolicy\Attestation\VerificationResult;
use WilfridTerry\VerifyPolicy\Attestation\VerificationStatus;
use WilfridTerry\VerifyPolicy\GitHub\GitHubAuthentication;
use WilfridTerry\VerifyPolicy\Lock\InvalidLockFile;
use WilfridTerry\VerifyPolicy\Lock\LockedPackage;
use WilfridTerry\VerifyPolicy\Lock\LockReader;
use WilfridTerry\VerifyPolicy\Policy\InvalidPolicy;
use WilfridTerry\VerifyPolicy\Policy\VerificationPolicy;

final class VerifyAttestationsCommand extends BaseCommand
{
    public const NAME = 'verify-attestations';

    /**
     * @param (\Closure(Composer, VerificationPolicy): PackageVerifier)|null $verifierFactory replaces the network-backed verifier, for tests
     */
    public function __construct(
        private readonly LockReader $lockReader = new LockReader(),
        private readonly ?\Closure $verifierFactory = null,
    ) {
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Verifies that locked packages were built and signed by the source the policy expects.')
            ->addOption('no-dev', null, InputOption::VALUE_NONE, 'Skip packages from require-dev.')
            ->setHelp(<<<'HELP'
                The <info>%command.name%</info> command checks GitHub artifact attestations
                for the packages listed in the project's verification policy:

                    "extra": {
                        "verify-policy": {
                            "attestations": {
                                "vendor/package": { "workflow": ".github/workflows/release.yml" }
                            }
                        }
                    }

                For each listed package it downloads the dist artifact from composer.lock and
                requires an attestation signed by that workflow, for the tag of the locked version,
                built from the locked commit.

                A GitHub token is required (Composer's github-oauth setting or GITHUB_TOKEN).
                The command exits with 1 when a listed package is not verified.
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getIO();
        $composer = $this->requireComposer();

        try {
            $policy = VerificationPolicy::fromExtra($composer->getPackage()->getExtra());
        } catch (InvalidPolicy $e) {
            $io->writeError(\sprintf('<error>%s</error>', $e->getMessage()));

            return self::FAILURE;
        }

        $locker = $composer->getLocker();
        if (!$locker->isLocked()) {
            $io->writeError('<error>No composer.lock found. Run "composer update" first.</error>');

            return self::FAILURE;
        }

        try {
            $packages = $this->lockReader->read($locker->getLockData());
        } catch (InvalidLockFile $e) {
            $io->writeError(\sprintf('<error>%s</error>', $e->getMessage()));

            return self::FAILURE;
        }

        if ($input->getOption('no-dev') === true) {
            $packages = array_values(array_filter($packages, static fn(LockedPackage $p): bool => !$p->dev));
        }

        $this->warnAboutUnknownPolicyEntries($policy, $packages);

        $required = array_filter($packages, static fn(LockedPackage $p): bool => $policy->requirementFor($p->name) !== null);
        if ($required !== [] && !GitHubAuthentication::ensureToken($io)) {
            $io->writeError('<error>Cannot verify attestations: no GitHub token.</error>');
            $io->writeError(GitHubAuthentication::MISSING_TOKEN_HELP);

            return self::FAILURE;
        }

        $verifier = $this->verifierFactory !== null
            ? ($this->verifierFactory)($composer, $policy)
            : self::networkVerifier($composer, $policy);

        $results = [];
        foreach ($packages as $package) {
            $results[] = $verifier->verify($package);
        }

        $this->render($results, $output);

        if ($policy->isEmpty()) {
            $io->write(\sprintf(
                '<comment>No packages require attestations. List them under extra.%s.attestations, see "composer help %s".</comment>',
                VerificationPolicy::EXTRA_KEY,
                self::NAME,
            ));

            return self::SUCCESS;
        }

        $failed = array_filter($results, static fn(VerificationResult $r): bool => !$r->verdict->status->satisfiesPolicy());
        if ($failed !== []) {
            $io->writeError(\sprintf('<error>%d of %d required package(s) failed verification.</error>', \count($failed), \count($required)));

            return self::FAILURE;
        }

        $io->write(\sprintf('<info>All %d required package(s) verified.</info>', \count($required)));

        return self::SUCCESS;
    }

    private static function networkVerifier(Composer $composer, VerificationPolicy $policy): PackageVerifier
    {
        $httpDownloader = $composer->getLoop()->getHttpDownloader();

        return new PackageVerifier(
            $policy,
            new DistDownloader($httpDownloader),
            ThePhpFoundationVerifier::forGitHub($httpDownloader),
        );
    }

    /**
     * @param list<LockedPackage> $packages
     */
    private function warnAboutUnknownPolicyEntries(VerificationPolicy $policy, array $packages): void
    {
        $locked = array_map(static fn(LockedPackage $p): string => strtolower($p->name), $packages);
        foreach ($policy->packageNames() as $name) {
            if (!\in_array(strtolower($name), $locked, true)) {
                $this->getIO()->writeError(\sprintf('<warning>The policy lists %s, which is not in composer.lock.</warning>', $name));
            }
        }
    }

    /**
     * @param list<VerificationResult> $results
     */
    private function render(array $results, OutputInterface $output): void
    {
        $table = new Table($output);
        $table->setHeaders(['Package', 'Version', 'Expected signer', 'Result']);

        $details = [];
        foreach ($results as $result) {
            $status = $result->verdict->status;
            $table->addRow([
                $result->package->name . ($result->package->dev ? ' <comment>(dev)</comment>' : ''),
                $result->package->version,
                $result->expectedSigner !== null
                    ? $result->expectedSigner->repository . ' ' . $result->expectedSigner->workflow . ' @ ' . $result->expectedSigner->tag
                    : '-',
                self::styled($status),
            ]);

            if (!$status->satisfiesPolicy()) {
                $details[] = \sprintf('  <comment>%s</comment>: %s', $result->package->name, $result->verdict->reason);
            }
        }

        $table->render();

        if ($details !== []) {
            $output->writeln(['', 'Details:', ...$details, '']);
        }
    }

    private static function styled(VerificationStatus $status): string
    {
        return match ($status) {
            VerificationStatus::Verified => '<info>✔ verified</info>',
            VerificationStatus::NotRequired => 'not required',
            VerificationStatus::NoAttestation, VerificationStatus::Rejected, VerificationStatus::Unverifiable => \sprintf('<error>✘ %s</error>', $status->value),
        };
    }
}
