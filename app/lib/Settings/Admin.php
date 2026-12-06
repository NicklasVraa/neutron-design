<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Settings;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Service\Coverage;
use OCA\NeutronTheme\Service\IconHealer;
use OCA\NeutronTheme\Service\Settings;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IDateTimeFormatter;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;
use OCP\Util;

/** Schalter und Durchsicht der automatisch ergänzten Icons unter Verwaltung → Design. */
class Admin implements ISettings {
	public function __construct(
		private Settings $settings,
		private Coverage $coverage,
		private IconHealer $healer,
		private IURLGenerator $urlGenerator,
		private IDateTimeFormatter $dateTimeFormatter,
	) {
	}

	public function getForm(): TemplateResponse {
		Util::addScript(Application::APP_ID, 'admin');
		Util::addTranslations(Application::APP_ID);
		Util::addStyle(Application::APP_ID, 'admin');

		$result = $this->coverage->lastResult();
		$overrides = $this->healer->overrides();
		$rows = [];
		// Reihenfolge: zuerst, was angesehen werden sollte
		foreach ($result['auto_wahrscheinlich'] ?? [] as $mdi => $icon) {
			$rows[$mdi] = ['mdi' => $mdi, 'icon' => $icon, 'state' => 'ansehen'];
		}
		foreach ($result['icons'] ?? [] as $mdi) {
			$rows[$mdi] = ['mdi' => $mdi, 'icon' => null, 'state' => 'keine'];
		}
		foreach ($result['auto_sicher'] ?? [] as $mdi => $icon) {
			$state = isset($overrides[$mdi]) ? 'bestaetigt' : 'sicher';
			$rows[$mdi] = ['mdi' => $mdi, 'icon' => $icon, 'state' => $state];
		}
		foreach ($overrides as $mdi => $value) {
			if ($value === 'original') {
				$rows[$mdi] = ['mdi' => $mdi, 'icon' => null, 'state' => 'original'];
			}
		}

		// Bestätigte/gewählte Zuordnungen im Format von mdi-map.json
		$export = [];
		foreach ($overrides as $mdi => $value) {
			if ($value !== 'original') {
				$export[$mdi] = $value;
			}
		}

		return new TemplateResponse(Application::APP_ID, 'admin', [
			'enabled' => $this->settings->isEnabled(),
			'guest' => $this->settings->isGuestEnabled(),
			'heal' => $this->settings->isHealEnabled(),
			'isViolet' => $this->adminPrimaryIsViolet(),
			'palette' => $this->settings->getPalette(),
			'palettes' => Settings::PALETTES,
			'rows' => array_values($rows),
			'apps' => $result['apps'] ?? [],
			'settingsIcons' => $result['settings'] ?? [],
			// in der Zeitzone des angemeldeten Benutzers
			'checked' => $this->coverage->lastChecked() > 0
				? $this->dateTimeFormatter->formatDateTime($this->coverage->lastChecked(), 'short', 'short')
				: '',
			'export' => $export === [] ? '' : json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
			'lucideNames' => $this->healer->lucideNames(),
			'previewBase' => $this->urlGenerator->linkToRoute('neutron_theme.icons.lucide', ['name' => 'NAME']),
		], '');
	}

	/** Primärfarbe der Instanz (Admin-Einstellung, nicht die eines Benutzers) */
	private function adminPrimaryIsViolet(): bool {
		try {
			$color = \OCP\Server::get(\OCA\Theming\ThemingDefaults::class)->getDefaultColorPrimary();
		} catch (\Throwable) {
			return true;                       // im Zweifel keinen Knopf zeigen
		}
		return strtolower($color) === '#6d4aff';
	}

	public function getSection(): string {
		return 'theming';
	}

	public function getPriority(): int {
		return 5;
	}
}
