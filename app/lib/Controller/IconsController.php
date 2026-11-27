<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Controller;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Service\Coverage;
use OCA\NeutronTheme\Service\IconHealer;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * Durchsicht der automatisch ergänzten Icons (Verwaltung → Design).
 * Nur für Administratoren (kein NoAdminRequired).
 */
class IconsController extends Controller {
	public function __construct(
		IRequest $request,
		private IconHealer $healer,
		private Coverage $coverage,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/** Entscheidung speichern und sofort neu heilen (CSS und Glocke aktualisieren). */
	public function override(string $mdi, string $value): JSONResponse {
		try {
			$this->healer->setOverride($mdi, $value);
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse(['ok' => false, 'error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		$this->coverage->run(true);
		return new JSONResponse(['ok' => true]);
	}

	/** Vorschau eines Lucide-Icons als SVG (lesend, als <img> eingebunden – daher ohne CSRF-Token). */
	#[NoCSRFRequired]
	public function lucide(string $name): DataDisplayResponse {
		$svg = $this->healer->lucideSvg($name);
		if ($svg === null) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND);
		}
		$response = new DataDisplayResponse($svg, Http::STATUS_OK, ['Content-Type' => 'image/svg+xml']);
		$response->cacheFor(86400);
		return $response;
	}
}
