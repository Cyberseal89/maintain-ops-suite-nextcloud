<?php
declare(strict_types=1);

namespace OCA\OpsSuite\AppInfo;

use OCA\OpsSuite\Listener\UserLoggedInListener;
use OCA\OpsSuite\Notification\Notifier;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\User\Events\UserLoggedInEvent;

/**
 * Background job (AltofleetOfflineCheck) and repair step (SeedFailureModes)
 * are declared in appinfo/info.xml — IRegistrationContext has never offered
 * registerBackgroundJob/registerRepairStep on any Nextcloud version.
 */
class Application extends App implements IBootstrap {
    public const APP_ID    = 'ops_suite';
    public const SOP_FOLDER = 'PMS Procedures';

    public function __construct() {
        parent::__construct(self::APP_ID);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerNotifierService(Notifier::class);
        $context->registerEventListener(UserLoggedInEvent::class, UserLoggedInListener::class);
    }

    public function boot(IBootContext $context): void {
    }
}
