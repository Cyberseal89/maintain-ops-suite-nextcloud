<?php
declare(strict_types=1);

namespace OCA\OpsSuite\Listener;

use OCA\OpsSuite\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Files\IRootFolder;
use OCP\User\Events\UserLoggedInEvent;

/**
 * Ensures every user has the SOP folder after login.
 * Replaces the private \OC\User::postLogin emitter hook.
 *
 * @template-implements IEventListener<UserLoggedInEvent>
 */
class UserLoggedInListener implements IEventListener {

    public function __construct(private readonly IRootFolder $rootFolder) {}

    public function handle(Event $event): void {
        if (!($event instanceof UserLoggedInEvent)) return;
        try {
            $userFolder = $this->rootFolder->getUserFolder($event->getUser()->getUID());
            if (!$userFolder->nodeExists(Application::SOP_FOLDER)) {
                $userFolder->newFolder(Application::SOP_FOLDER);
            }
        } catch (\Throwable $e) {}
    }
}
