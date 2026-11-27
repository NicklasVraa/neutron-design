<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Service;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IAppConfig;

/**
 * Selbstheilung: Bedien-Icons, die das Neutron-Design noch nicht kennt, werden
 * über die mitgelieferte, vorausberechnete Tabelle (data/mdi-lucide.json) einem
 * Lucide-Icon zugeordnet. Daraus entsteht neutron-icons-auto.css im Datenbereich
 * der App – offline, ohne Verbindung nach außen.
 */
class IconHealer {
	public const KEY_VERSION = 'auto_css_version';
	public const KEY_OVERRIDES = 'icon_overrides';
	private const FOLDER = 'css';
	private const FILE = 'neutron-icons-auto.css';
	/** Gefüllte Zustands-Icons (wie FILLED in build.py) */
	private const FILLED = ['star', 'favorite', 'heart', 'circle', 'pin', 'bookmark', 'flag'];

	public function __construct(
		private IAppDataFactory $appDataFactory,
		private IAppConfig $appConfig,
		private Settings $settings,
	) {
	}

	/**
	 * @param list<string> $missing MDI-Namen ohne Neutron-Gegenstück
	 * @return array{sicher: array<string,string>, wahrscheinlich: array<string,string>, keine: list<string>}
	 */
	public function heal(array $missing): array {
		$dir = dirname(__DIR__, 2) . '/data';
		$table = json_decode((string)@file_get_contents("$dir/mdi-lucide.json"), true) ?: [];
		$lucide = json_decode((string)@file_get_contents("$dir/lucide.json"), true) ?: [];
		$overrides = $this->overrides();

		$out = ['sicher' => [], 'wahrscheinlich' => [], 'keine' => []];
		if (!$this->settings->isHealEnabled()) {          // Selbstheilung abgeschaltet
			$out['keine'] = array_values($missing);
			$this->writeCss([], $lucide);
			return $out;
		}
		foreach ($missing as $mdi) {
			$choice = $overrides[$mdi] ?? null;
			if ($choice === 'original') {
				continue;                                   // bewusst Original behalten
			}
			if (is_string($choice) && isset($lucide[$choice])) {
				$out['sicher'][$mdi] = $choice;             // von Hand bestätigt / gewählt
				continue;
			}
			[$icon, $level] = $table[$mdi] ?? [null, 'keine'];
			if ($icon === null || !isset($lucide[$icon]) || !in_array($level, ['kuratiert', 'sicher', 'wahrscheinlich'], true)) {
				$out['keine'][] = $mdi;
				continue;
			}
			$out[$level === 'wahrscheinlich' ? 'wahrscheinlich' : 'sicher'][$mdi] = $icon;
		}

		$this->writeCss($out['sicher'] + $out['wahrscheinlich'], $lucide);
		return $out;
	}

	/**
	 * Entscheidung aus der Durchsicht speichern.
	 * $value: Lucide-Name (bestätigt oder selbst gewählt), 'original' oder '' (zurücksetzen).
	 */
	public function setOverride(string $mdi, string $value): void {
		if (!preg_match('/^[a-z0-9-]+$/', $mdi)) {
			throw new \InvalidArgumentException('ungültiger Name');
		}
		$overrides = $this->overrides();
		if ($value === '') {
			unset($overrides[$mdi]);
		} elseif ($value === 'original' || $this->lucideSvg($value) !== null) {
			$overrides[$mdi] = $value;
		} else {
			throw new \InvalidArgumentException('unbekanntes Lucide-Icon');
		}
		ksort($overrides);
		$this->appConfig->setValueString(Application::APP_ID, self::KEY_OVERRIDES, json_encode($overrides));
	}

	/** Vollständiges Lucide-SVG (für Vorschauen), oder null wenn unbekannt. */
	public function lucideSvg(string $name): ?string {
		$inner = $this->lucide()[$name] ?? null;
		if (!is_string($inner)) {
			return null;
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" '
			. 'stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
	}

	/** @return list<string> */
	public function lucideNames(): array {
		return array_keys($this->lucide());
	}

	/** @return array<string,string> */
	private function lucide(): array {
		static $cache = null;
		if ($cache === null) {
			$cache = json_decode((string)@file_get_contents(dirname(__DIR__, 2) . '/data/lucide.json'), true) ?: [];
		}
		return $cache;
	}

	/** @return array<string,string> mdi => 'original' | Lucide-Name */
	public function overrides(): array {
		$v = json_decode($this->appConfig->getValueString(Application::APP_ID, self::KEY_OVERRIDES, '{}'), true);
		return is_array($v) ? $v : [];
	}

	public function version(): string {
		return $this->appConfig->getValueString(Application::APP_ID, self::KEY_VERSION, '');
	}

	public function css(): ?string {
		try {
			return $this->folder()->getFile(self::FILE)->getContent();
		} catch (\Throwable) {
			return null;
		}
	}

	/** @param array<string,string> $map mdi => lucide */
	private function writeCss(array $map, array $lucide): void {
		ksort($map);
		if ($map === []) {
			try {
				$this->folder()->getFile(self::FILE)->delete();
			} catch (\Throwable) {
			}
			$this->appConfig->setValueString(Application::APP_ID, self::KEY_VERSION, '');
			return;
		}

		$svg = $path = $rules = [];
		foreach ($map as $mdi => $icon) {
			$svg[] = ".material-design-icon.$mdi-icon > svg";
			$path[] = ".material-design-icon.$mdi-icon > svg > path";
			$rules[] = ".material-design-icon.$mdi-icon { --pn-i: " . $this->mask($lucide[$icon], in_array($mdi, self::FILLED, true)) . '; }';
		}
		$css = "/* Neutron-Design: automatisch ergänzte Bedien-Icons (Selbstheilung) */\n"
			. implode(', ', $svg) . ' { background-color: currentColor; -webkit-mask: var(--pn-i) center / 100% 100% no-repeat !important; '
			. "mask: var(--pn-i) center / 100% 100% no-repeat !important; }\n"
			. implode(', ', $path) . " { fill: transparent !important; }\n"
			. implode("\n", $rules) . "\n";

		$version = substr(sha1($css), 0, 12);
		if ($version === $this->version() && $this->css() !== null) {
			return;
		}
		$folder = $this->folder();
		try {
			$folder->getFile(self::FILE)->putContent($css);
		} catch (NotFoundException) {
			$folder->newFile(self::FILE, $css);
		}
		$this->appConfig->setValueString(Application::APP_ID, self::KEY_VERSION, $version);
	}

	/** Gleiche Maske wie mask_url() in build.py: Linienstärke 1,75, optional gefüllt. */
	private function mask(string $inner, bool $filled): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="' . ($filled ? '#000' : 'none')
			. '" stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
		return 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
	}

	private function folder(): ISimpleFolder {
		$appData = $this->appDataFactory->get(Application::APP_ID);
		try {
			return $appData->getFolder(self::FOLDER);
		} catch (NotFoundException) {
			return $appData->newFolder(self::FOLDER);
		}
	}
}
