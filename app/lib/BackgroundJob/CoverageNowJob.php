<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\BackgroundJob;

use OCA\NeutronTheme\Service\Coverage;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;

/** Einmalige Prüfung, angestoßen durch das Installieren/Ändern einer App. */
class CoverageNowJob extends QueuedJob {
	public function __construct(
		ITimeFactory $time,
		private Coverage $coverage,
	) {
		parent::__construct($time);
	}

	protected function run($argument): void {
		$this->coverage->run();
	}
}
