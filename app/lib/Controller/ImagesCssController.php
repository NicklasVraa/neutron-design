<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Controller;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;
use OCP\IURLGenerator;

/**
 * Liefert CSS-Dateien aus, die Bildpfade in CSS-Variablen enthalten.
 * In Variablen wird url() dort aufgelöst, wo Nextcloud sie verwendet – daher
 * steht in den Dateien der Platzhalter __NEUTRON_IMG__, und hier wird der echte
 * Web-Pfad der App eingesetzt (Apps können in /apps, /custom_apps usw. liegen).
 */
class ImagesCssController extends Controller {
	/** erlaubte Dateien (css/neutron-<name>.css) */
	public const FILES = ['images', 'violet'];

	public function __construct(
		IRequest $request,
		private IURLGenerator $urlGenerator,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[PublicPage]
	#[NoCSRFRequired]
	public function get(string $name): DataDisplayResponse {
		$file = dirname(__DIR__, 2) . '/css/neutron-' . $name . '.css';
		if (!in_array($name, self::FILES, true) || !is_file($file)) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND, ['Content-Type' => 'text/css']);
		}
		$img = rtrim($this->urlGenerator->linkTo(Application::APP_ID, 'img'), '/');
		$css = str_replace('__NEUTRON_IMG__', $img, (string)file_get_contents($file));
		$response = new DataDisplayResponse($css, Http::STATUS_OK, ['Content-Type' => 'text/css; charset=utf-8']);
		$response->cacheFor(31536000);           // Version (Änderungszeit) steht in der URL
		return $response;
	}

	/** URL mit Versionsangabe für den Listener, oder null wenn die Datei fehlt. */
	public static function url(IURLGenerator $urlGenerator, string $name): ?string {
		$file = dirname(__DIR__, 2) . '/css/neutron-' . $name . '.css';
		if (!is_file($file)) {
			return null;
		}
		return $urlGenerator->linkToRoute(Application::APP_ID . '.images_css.get', ['name' => $name])
			. '?v=' . filemtime($file);
	}
}
