<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Controller;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Service\Coverage;
use OCA\NeutronTheme\Service\Settings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Speichert die Schalter. Nur für Administratoren (Standard ohne NoAdminRequired). */
class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private Settings $settings,
		private Coverage $coverage,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	public function set(string $key, bool $value): JSONResponse {
		try {
			$this->settings->set($key, $value);
		} catch (\InvalidArgumentException) {
			return new JSONResponse(['ok' => false], Http::STATUS_BAD_REQUEST);
		}
		if ($key === Settings::KEY_HEAL) {
			$this->coverage->run(true);          // Zusatz-CSS sofort erzeugen bzw. entfernen
		}
		return new JSONResponse(['ok' => true]);
	}

	public function palette(string $value): JSONResponse {
		try {
			$this->settings->setPalette($value);
		} catch (\InvalidArgumentException) {
			return new JSONResponse(['ok' => false], Http::STATUS_BAD_REQUEST);
		}
		return new JSONResponse(['ok' => true]);
	}

	/**
	 * Neutron-Violett als Primärfarbe der Instanz setzen – nur auf ausdrücklichen
	 * Klick des Admins (Verwaltung → Design). Über die Theming-App, damit deren
	 * Zwischenspeicher mit erneuert wird.
	 */
	public function violet(): JSONResponse {
		try {
			\OCP\Server::get(\OCA\Theming\ThemingDefaults::class)->set('primary_color', '#6D4AFF');
		} catch (\Throwable $e) {
			return new JSONResponse(['ok' => false, 'error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
		return new JSONResponse(['ok' => true]);
	}
}
