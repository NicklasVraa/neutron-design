<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Controller;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Defaults;
use OCP\IRequest;
use OCP\IURLGenerator;

/**
 * Manifest der installierbaren App (Chrome/Edge) für die ganze Instanz.
 * Nextclouds eigenes Manifest gilt nur für die jeweilige App; mit Geltungsbereich „/“
 * wechselt ein installiertes Fenster ohne Hinweisbalken zwischen den Apps.
 * Name, Farbe und Icons kommen aus den Theming-Einstellungen der Instanz.
 */
class ManifestController extends Controller {
	public function __construct(
		IRequest $request,
		private IURLGenerator $urlGenerator,
		private Defaults $defaults,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[PublicPage]
	#[NoCSRFRequired]
	public function get(): JSONResponse {
		$name = $this->defaults->getName();
		$color = $this->defaults->getColorPrimary();
		$data = [
			'id' => '/',
			'name' => $name,
			'short_name' => $name,
			'description' => $this->defaults->getSlogan(),
			'start_url' => $this->urlGenerator->getWebroot() . '/',
			'scope' => $this->urlGenerator->getWebroot() . '/',
			'display' => 'standalone',
			'theme_color' => $color,
			'background_color' => $color,
			'icons' => [
				[
					'src' => $this->urlGenerator->linkToRoute('theming.Icon.getTouchIcon', ['app' => 'core']),
					'type' => 'image/png',
					'sizes' => '512x512',
					'purpose' => 'any',
				],
				[
					'src' => $this->urlGenerator->linkToRoute('theming.Icon.getFavicon', ['app' => 'core']),
					'type' => 'image/svg+xml',
					'sizes' => 'any',
				],
			],
		];
		$response = new JSONResponse($data);
		$response->addHeader('Content-Type', 'application/manifest+json; charset=utf-8');
		$response->cacheFor(3600);
		return $response;
	}
}
