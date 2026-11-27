<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Service;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\IAppConfig;

/**
 * Die Schalter der App. Beide stehen standardmäßig auf an.
 *  - enabled: Neutron-Design überhaupt aktiv
 *  - guest:   auch auf Seiten ohne Anmeldung (Anmeldeseite, öffentliche Freigaben)
 *  - heal:    fehlende Bedien-Icons automatisch ergänzen (Selbstheilung)
 */
class Settings {
	public const KEY_ENABLED = 'enabled_design';
	public const KEY_GUEST = 'guest_pages';
	public const KEY_HEAL = 'self_heal';

	public function __construct(
		private IAppConfig $appConfig,
	) {
	}

	public function isEnabled(): bool {
		return $this->appConfig->getValueBool(Application::APP_ID, self::KEY_ENABLED, true);
	}

	public function isGuestEnabled(): bool {
		return $this->appConfig->getValueBool(Application::APP_ID, self::KEY_GUEST, true);
	}

	/** Selbstheilung: fehlende Bedien-Icons automatisch ergänzen */
	public function isHealEnabled(): bool {
		return $this->appConfig->getValueBool(Application::APP_ID, self::KEY_HEAL, true);
	}

	public function set(string $key, bool $value): void {
		if (!in_array($key, [self::KEY_ENABLED, self::KEY_GUEST, self::KEY_HEAL], true)) {
			throw new \InvalidArgumentException('unknown setting');
		}
		$this->appConfig->setValueBool(Application::APP_ID, $key, $value);
	}
}
