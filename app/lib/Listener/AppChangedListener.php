<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Listener;

use OCA\NeutronTheme\BackgroundJob\CoverageNowJob;
use OCP\BackgroundJob\IJobList;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Eine App wurde installiert, ein-/ausgeschaltet oder aktualisiert:
 * Abdeckungsprüfung im Hintergrund anstoßen (nicht im laufenden Aufruf,
 * weil sie den Code aller Apps durchsucht).
 *
 * @template-implements IEventListener<Event>
 */
class AppChangedListener implements IEventListener {
	public function __construct(
		private IJobList $jobList,
	) {
	}

	public function handle(Event $event): void {
		if (!$this->jobList->has(CoverageNowJob::class, null)) {
			$this->jobList->add(CoverageNowJob::class);
		}
	}
}
