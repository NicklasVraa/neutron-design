<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Listener;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Controller\ImagesCssController;
use OCA\NeutronTheme\Service\IconHealer;
use OCA\NeutronTheme\Service\Settings;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\Defaults;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IURLGenerator;
use OCP\Util;

/**
 * Hängt die Neutron-Stylesheets an jede Seite.
 * Die Dateien bekommen ?v=<Änderungszeit>, damit Browser und Cloudflare
 * nach jeder Änderung automatisch die neue Fassung laden.
 *
 * @template-implements IEventListener<BeforeTemplateRenderedEvent|BeforeLoginTemplateRenderedEvent>
 */
class BeforeTemplateRenderedListener implements IEventListener {
	/** Reihenfolge zählt: Grund-Design zuerst, Icons danach. */
	private const STYLES = ['neutron', 'neutron-icons'];
	/** Neutron-Violett: dafür gibt es eine fein abgestimmte Palette (css/neutron-violet.css) */
	public const VIOLET = '#6d4aff';

	private static bool $added = false;

	public function __construct(
		private Settings $settings,
		private IURLGenerator $urlGenerator,
		private IconHealer $healer,
		private Defaults $defaults,
	) {
	}

	public function handle(Event $event): void {
		if (self::$added || !$this->settings->isEnabled()) {
			return;
		}

		if ($event instanceof BeforeLoginTemplateRenderedEvent) {
			$guest = true;
		} elseif ($event instanceof BeforeTemplateRenderedEvent) {
			$guest = !$event->isLoggedIn();
		} else {
			return;
		}
		if ($guest && !$this->settings->isGuestEnabled()) {
			return;
		}

		self::$added = true;
		foreach (self::STYLES as $name) {
			$this->addStylesheet($name);
		}
		// Bildersetzung (Pfad zur Laufzeit) und – nur bei Neutron-Violett – die abgestimmte Palette.
		// getColorPrimary() berücksichtigt auch eine vom Benutzer selbst gewählte Farbe.
		$palette = $this->settings->getPalette();
		$parts = ['images'];
		if ($palette === 'default' && strtolower($this->defaults->getColorPrimary()) === self::VIOLET) {
			$parts[] = 'violet';
		}
		foreach ($parts as $name) {
			$href = ImagesCssController::url($this->urlGenerator, $name);
			if ($href !== null) {
				Util::addHeader('link', ['rel' => 'stylesheet', 'href' => $href]);
			}
		}
		if ($palette !== 'default') {
			$this->addStylesheet('neutron-palette-' . $palette);
		}
		// Selbstheilung: automatisch ergänzte Bedien-Icons, nur wenn vorhanden
		$auto = $this->healer->version();
		if ($auto !== '') {
			Util::addHeader('link', ['rel' => 'stylesheet',
				'href' => $this->urlGenerator->linkToRoute('neutron_theme.auto_css.get') . '?v=' . $auto]);
		}
		// Manifest-Austausch und Dateityp-Icons (siehe js/neutron.js)
		Util::addScript(Application::APP_ID, 'neutron');
	}

	private function addStylesheet(string $name): void {
		$rel = 'css/' . $name . '.css';
		$file = dirname(__DIR__, 2) . '/' . $rel;
		if (!is_file($file)) {
			return;
		}
		$href = $this->urlGenerator->linkTo(Application::APP_ID, $rel) . '?v=' . filemtime($file);
		Util::addHeader('link', ['rel' => 'stylesheet', 'href' => $href]);
	}
}
