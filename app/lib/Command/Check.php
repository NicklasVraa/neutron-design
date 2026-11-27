<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Command;

use OCA\NeutronTheme\Service\Coverage;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** occ neutron:pruefen – Abdeckungsprüfung sofort ausführen (meldet Lücken auch an die Glocke). */
class Check extends Command {
	public function __construct(
		private Coverage $coverage,
	) {
		parent::__construct();
	}

	protected function configure(): void {
		$this->setName('neutron:pruefen')
			->setDescription('Checks whether Neutron Design covers all icons of the installed apps')
			->addOption('test-luecke', null, InputOption::VALUE_NONE, 'Simulates a gap (tests the notification)');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int {
		$result = $this->coverage->run(true, (bool)$input->getOption('test-luecke'));
		$fmt = static function (array $map): string {
			$o = [];
			foreach ($map as $k => $v) {
				$o[] = "$k → $v";
			}
			return implode(', ', $o);
		};
		$rows = [
			['Auto (certain)', $result['auto_sicher'] === [] ? '–' : $fmt($result['auto_sicher']), 0],
			['Auto (review)', $result['auto_wahrscheinlich'] === [] ? '–' : $fmt($result['auto_wahrscheinlich']), count($result['auto_wahrscheinlich'])],
			['No match', $result['icons'] === [] ? '–' : implode(', ', $result['icons']), count($result['icons'])],
			['App icons', $result['apps'] === [] ? '✔ all covered' : '✘ ' . implode(', ', $result['apps']), count($result['apps'])],
			['Settings icons', $result['settings'] === [] ? '✔ all covered' : '✘ ' . implode(', ', $result['settings']), count($result['settings'])],
		];
		$gaps = 0;
		foreach ($rows as [$label, $text, $n]) {
			$gaps += $n;
			$output->writeln(sprintf('%-20s %s', $label . ':', $text));
		}
		$output->writeln($gaps === 0 ? '✔ Neutron Design covers everything.' : "⚠ $gaps to review – notification sent to administrators.");
		return $gaps === 0 ? 0 : 1;
	}
}
