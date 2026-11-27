<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\AppInfo;

use OCA\NeutronTheme\Listener\AppChangedListener;
use OCA\NeutronTheme\Listener\BeforeTemplateRenderedListener;
use OCA\NeutronTheme\Notification\Notifier;
use OCP\App\Events\AppDisableEvent;
use OCP\App\Events\AppEnableEvent;
use OCP\App\Events\AppUpdateEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'neutron_theme';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		// Design auf jeder Seite
		$context->registerEventListener(BeforeTemplateRenderedEvent::class, BeforeTemplateRenderedListener::class);
		$context->registerEventListener(BeforeLoginTemplateRenderedEvent::class, BeforeTemplateRenderedListener::class);

		// Abdeckungsprüfung, sobald sich eine App ändert; Ergebnis an die Glocke
		$context->registerEventListener(AppEnableEvent::class, AppChangedListener::class);
		$context->registerEventListener(AppDisableEvent::class, AppChangedListener::class);
		$context->registerEventListener(AppUpdateEvent::class, AppChangedListener::class);
		$context->registerNotifierService(Notifier::class);
	}

	public function boot(IBootContext $context): void {
	}
}
