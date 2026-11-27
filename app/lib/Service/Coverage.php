<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Service;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IURLGenerator;
use OCP\Notification\IManager as INotificationManager;
use OCP\Util;
use Psr\Log\LoggerInterface;

/**
 * Prüft, ob das Neutron-Design alle Icons der installierten Apps abdeckt
 * (dieselbe Prüfung wie neutron-pruefen, nur innerhalb von Nextcloud):
 *  - Bedien-Icons (Material Design) im Code der aktiven Apps
 *  - App-Icons der Navigation (App-Menü)
 *  - Icons der Einstellungs-Seitenleiste
 * Findet sie Lücken, bekommen alle Administratoren eine Benachrichtigung.
 */
class Coverage {
	/** Bewusst nicht ersetzt: Checkboxen, Optionsfelder, Lade-Kreisel */
	private const IGNORE = '/^(checkbox-|radiobox-|loading$)/';
	private const KEY_FINGERPRINT = 'coverage_fingerprint';
	private const KEY_RESULT = 'coverage_result';
	private const KEY_CHECKED = 'coverage_checked';

	public function __construct(
		private IAppManager $appManager,
		private INotificationManager $notificationManager,
		private IGroupManager $groupManager,
		private IAppConfig $appConfig,
		private IURLGenerator $urlGenerator,
		private LoggerInterface $logger,
		private IconHealer $healer,
	) {
	}

	/**
	 * Prüft nur, wenn sich seit der letzten Prüfung etwas geändert hat
	 * (Apps, Versionen, Nextcloud-Version, Neutron-Icon-CSS) – oder wenn $force.
	 *
	 * $testGap täuscht eine Lücke vor (nur zum Testen der Benachrichtigung).
	 *
	 * @return array<string, mixed>|null null = nichts geändert
	 */
	public function run(bool $force = false, bool $testGap = false): ?array {
		$fingerprint = $this->fingerprint();
		if (!$force && $fingerprint === $this->appConfig->getValueString(Application::APP_ID, self::KEY_FINGERPRINT, '')) {
			return null;
		}

		$result = $this->check();
		if ($testGap) {
			$result['icons'][] = 'test-icon (nur Test)';
		}
		// Selbstheilung: fehlende Bedien-Icons automatisch zuordnen
		$healed = $this->healer->heal($result['icons']);
		$result['icons'] = $healed['keine'];
		$result['auto_sicher'] = $healed['sicher'];
		$result['auto_wahrscheinlich'] = $healed['wahrscheinlich'];
		$this->appConfig->setValueString(Application::APP_ID, self::KEY_FINGERPRINT, $fingerprint);
		$this->appConfig->setValueString(Application::APP_ID, self::KEY_RESULT, json_encode($result));
		$this->appConfig->setValueInt(Application::APP_ID, self::KEY_CHECKED, time());
		$this->notify($result);
		return $result;
	}

	/** Ergebnis der letzten Prüfung (für die Durchsicht in den Einstellungen). */
	public function lastResult(): array {
		$r = json_decode($this->appConfig->getValueString(Application::APP_ID, self::KEY_RESULT, '{}'), true);
		return is_array($r) ? $r : [];
	}

	public function lastChecked(): int {
		return $this->appConfig->getValueInt(Application::APP_ID, self::KEY_CHECKED, 0);
	}

	private function fingerprint(): string {
		$apps = $this->appManager->getEnabledApps();
		sort($apps);
		$parts = [];
		foreach ($apps as $app) {
			$parts[] = $app . '@' . $this->appManager->getAppVersion($app);
		}
		$parts[] = 'nextcloud@' . implode('.', Util::getVersion());
		$css = $this->appDir() . '/css/neutron-icons.css';
		$parts[] = 'css@' . (is_file($css) ? filemtime($css) . '-' . filesize($css) : '0');
		return sha1(implode('|', $parts));
	}

	/** @return array{icons: list<string>, apps: list<string>, settings: list<string>} */
	public function check(): array {
		$result = [];
		foreach (['icons' => 'missingControlIcons', 'apps' => 'missingAppIcons', 'settings' => 'missingSettingsIcons'] as $key => $method) {
			try {
				$result[$key] = $this->$method();
			} catch (\Throwable $e) {
				// ein fehlerhafter Prüfteil darf die anderen nicht verhindern
				$this->logger->warning('Neutron-Design: Prüfung ' . $key . ' fehlgeschlagen', ['exception' => $e]);
				$result[$key] = [];
			}
		}
		return $result;
	}

	private function appDir(): string {
		return dirname(__DIR__, 2);
	}

	/** @return list<string> */
	private function missingControlIcons(): array {
		$dirs = [\OC::$SERVERROOT . '/dist'];
		foreach ($this->appManager->getEnabledApps() as $app) {
			try {
				$dirs[] = $this->appManager->getAppPath($app) . '/js';
			} catch (\Throwable) {
			}
		}

		$used = [];
		foreach ($dirs as $dir) {
			if (!is_dir($dir)) {
				continue;
			}
			$it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
			foreach ($it as $file) {
				$name = $file->getFilename();
				if (!preg_match('/\.m?js$/', $name)) {
					continue;
				}
				$code = @file_get_contents($file->getPathname());
				if ($code !== false && preg_match_all('/material-design-icon ([a-z0-9-]+)-icon/', $code, $m)) {
					foreach ($m[1] as $icon) {
						$used[$icon] = true;
					}
				}
			}
		}

		$covered = [];
		$css = @file_get_contents($this->appDir() . '/css/neutron-icons.css');
		if ($css !== false && preg_match_all('/\.material-design-icon\.([a-z0-9-]+)-icon \{ --pn-i/', $css, $m)) {
			$covered = array_flip($m[1]);
		}

		$missing = [];
		foreach (array_keys($used) as $icon) {
			if (!isset($covered[$icon]) && !preg_match(self::IGNORE, (string)$icon)) {
				$missing[] = (string)$icon;
			}
		}
		sort($missing);
		return $missing;
	}

	/** @return list<string> */
	private function missingAppIcons(): array {
		$missing = [];
		foreach ($this->appManager->getEnabledApps() as $app) {
			$info = $this->appManager->getAppInfo($app) ?? [];
			$navs = $info['navigations']['navigation'] ?? [];
			if (isset($navs['name']) || isset($navs['route']) || isset($navs['id'])) {
				$navs = [$navs]; // nur ein Eintrag
			}
			foreach ($navs as $nav) {
				if (!is_array($nav) || ($nav['type'] ?? 'link') === 'settings') {
					continue;
				}
				$icon = $nav['icon'] ?? 'app.svg';
				if (!is_file($this->appDir() . "/img/apps/$app/$icon")) {
					$missing[] = "$app/$icon";
				}
			}
		}
		$missing = array_values(array_unique($missing));
		sort($missing);
		return $missing;
	}

	/**
	 * Einstellungs-Abschnitte (IIconSection) im Code der aktiven Apps suchen.
	 * Nicht über den Settings-Manager: der braucht für persönliche Abschnitte
	 * einen angemeldeten Benutzer, den es im Hintergrund nicht gibt.
	 *
	 * @return list<string>
	 */
	private function missingSettingsIcons(): array {
		$missing = [];
		foreach ($this->appManager->getEnabledApps() as $app) {
			try {
				$lib = $this->appManager->getAppPath($app) . '/lib';
			} catch (\Throwable) {
				continue;
			}
			if (!is_dir($lib)) {
				continue;
			}
			$it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($lib, \FilesystemIterator::SKIP_DOTS));
			foreach ($it as $file) {
				if (!str_ends_with($file->getFilename(), '.php')) {
					continue;
				}
				$code = @file_get_contents($file->getPathname());
				if ($code === false || !str_contains($code, 'IIconSection')
					|| !preg_match_all("/imagePath\\('([a-z0-9_]+)', *'([^']+)'\\)/", $code, $m, PREG_SET_ORDER)) {
					continue;
				}
				foreach ($m as [, $imgApp, $img]) {
					$rel = $imgApp === 'core' ? "core/$img" : "apps/$imgApp/$img";
					if (!is_file($this->appDir() . '/img/' . $rel)) {
						$missing[] = $rel;
					}
				}
			}
		}
		$missing = array_values(array_unique($missing));
		sort($missing);
		return $missing;
	}

	/** @param array<string, mixed> $result */
	private function notify(array $result): void {
		// alte Meldung entfernen – ist alles abgedeckt, bleibt die Glocke leer
		$old = $this->notificationManager->createNotification();
		$old->setApp(Application::APP_ID)->setObject('coverage', 'neutron');
		$this->notificationManager->markProcessed($old);

		// still ergänzte („sicher“) Icons brauchen keine Nachricht
		if ($result['icons'] === [] && $result['apps'] === [] && $result['settings'] === []
			&& ($result['auto_wahrscheinlich'] ?? []) === []) {
			return;
		}

		$admins = $this->groupManager->get('admin');
		if ($admins === null) {
			return;
		}
		foreach ($admins->getUsers() as $user) {
			try {
				$n = $this->notificationManager->createNotification();
				$n->setApp(Application::APP_ID)
					->setUser($user->getUID())
					->setDateTime(new \DateTime())
					->setObject('coverage', 'neutron')
					->setSubject('coverage_gaps', $result);
				$this->notificationManager->notify($n);
			} catch (\Throwable $e) {
				$this->logger->warning('Neutron-Design: Benachrichtigung fehlgeschlagen', ['exception' => $e]);
			}
		}
	}
}
