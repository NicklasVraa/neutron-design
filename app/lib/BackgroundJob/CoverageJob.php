<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\BackgroundJob;

use OCA\NeutronTheme\Service\Coverage;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

/**
 * Stündlicher Abgleich. Prüft nur, wenn sich Apps, Versionen oder das
 * Neutron-Icon-CSS seit der letzten Prüfung geändert haben (sonst fast kostenlos).
 * Fängt auch Änderungen ab, die ohne App-Ereignis passieren (z. B. Nextcloud-Update).
 */
class CoverageJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private Coverage $coverage,
	) {
		parent::__construct($time);
		$this->setInterval(3600);
		$this->setTimeSensitivity(self::TIME_INSENSITIVE);
	}

	protected function run($argument): void {
		$this->coverage->run();
	}
}
