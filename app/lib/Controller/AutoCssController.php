<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Controller;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Service\IconHealer;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\IRequest;

/** Liefert neutron-icons-auto.css aus dem Datenbereich der App aus (Version steht in der URL). */
class AutoCssController extends Controller {
	public function __construct(
		IRequest $request,
		private IconHealer $healer,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[PublicPage]
	#[NoCSRFRequired]
	public function get(): DataDisplayResponse {
		$css = $this->healer->css();
		if ($css === null) {
			return new DataDisplayResponse('', Http::STATUS_NOT_FOUND, ['Content-Type' => 'text/css']);
		}
		$response = new DataDisplayResponse($css, Http::STATUS_OK, ['Content-Type' => 'text/css; charset=utf-8']);
		$response->cacheFor(31536000);              // Version steht in der URL
		return $response;
	}
}
