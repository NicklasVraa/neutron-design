<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Notification;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

/** Text der Glocken-Nachricht „Icons ohne Neutron-Stil“. */
class Notifier implements INotifier {
	public function __construct(
		private IURLGenerator $urlGenerator,
		private IFactory $l10nFactory,
	) {
	}

	public function getID(): string {
		return Application::APP_ID;
	}

	public function getName(): string {
		return $this->l10nFactory->get(Application::APP_ID)->t('Neutron Design');
	}

	public function prepare(INotification $notification, string $languageCode): INotification {
		if ($notification->getApp() !== Application::APP_ID || $notification->getSubject() !== 'coverage_gaps') {
			throw new UnknownNotificationException();
		}

		$l = $this->l10nFactory->get(Application::APP_ID, $languageCode);
		$p = $notification->getSubjectParameters();
		$lines = [];
		$todo = 0;
		$probably = $p['auto_wahrscheinlich'] ?? [];
		if ($probably !== []) {
			$todo += count($probably);
			$pairs = [];
			foreach ($probably as $mdi => $icon) {
				$pairs[] = "$mdi → $icon";
			}
			$lines[] = $l->t('Added automatically, please review: %s', [implode(', ', $pairs)]);
		}
		$labels = [
			'icons' => 'No match (original kept): %s',
			'apps' => 'App icons without Neutron style: %s',
			'settings' => 'Settings icons without Neutron style: %s',
		];
		foreach ($labels as $key => $label) {
			if (($p[$key] ?? []) !== []) {
				$todo += count($p[$key]);
				$lines[] = $l->t($label, [implode(', ', $p[$key])]);
			}
		}
		$quiet = count($p['auto_sicher'] ?? []);
		if ($quiet > 0) {
			$lines[] = $l->n('In addition, %n icon was added automatically.', 'In addition, %n icons were added automatically.', $quiet);
		}

		$notification->setParsedSubject($l->n('Neutron Design: %n icon to review', 'Neutron Design: %n icons to review', $todo));
		$notification->setParsedMessage(implode("\n", $lines));
		$notification->setLink($this->urlGenerator->linkToRouteAbsolute('settings.AdminSettings.index', ['section' => 'theming']));
		$notification->setIcon($this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath('core', 'actions/info.svg')));
		return $notification;
	}
}
