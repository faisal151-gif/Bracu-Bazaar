<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F20: Notification Center.
 */
class Notifications extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Notification_model');
    }

    public function index(): void
    {
        $this->requireAuth();
        $userId = $this->currentUserId();
        $this->Notification_model->sendOverdueReminders($userId);

        $filter = $this->queryText('show');
        if ($filter !== 'unread' && !isset(Notification_model::TYPES[$filter])) {
            $filter = '';
        }
        $this->renderView('notifications/index', [
            'title' => 'F20 - Notification Center',
            'notifications' => $this->Notification_model->listFor($userId, $filter),
            'filter' => $filter,
            'types' => Notification_model::TYPES,
            'preferences' => $this->Notification_model->preferences($userId),
            'emailEnabled' => (bool)$this->currentUser['email_notifications'],
            'flash' => $this->takeFlash(),
        ]);
    }

    /** Marks the notification as read and goes to the page it is about. */
    public function open(int $id): void
    {
        $this->requireAuth();
        $notification = $this->Notification_model->findOwned($id, $this->currentUserId());
        if ($notification === null) {
            $this->redirectTo('f20');
        }
        $this->Notification_model->markRead($id, $this->currentUserId());
        $this->redirectTo(Notification_model::target($notification));
    }

    public function read(int $id): void
    {
        $this->requireAuth();
        $this->Notification_model->markRead($id, $this->currentUserId());
        $this->redirectTo('f20');
    }

    public function readAll(): void
    {
        $this->requireAuth();
        $this->Notification_model->markAllRead($this->currentUserId());
        $this->redirectTo('f20');
    }

    public function preferences(): void
    {
        $this->requireAuth();
        $enabled = $this->input->post('types');
        $this->Notification_model->savePreferences(
            $this->currentUserId(),
            is_array($enabled) ? $enabled : [],
            $this->postText('email') === '1'
        );
        $this->backTo('f20', 'success', 'Your notification preferences were saved.');
    }

    /**
     * Command line only: "php index.php remind" sends everybody's overdue reminders.
     * Run it daily from Task Scheduler so reminders go out even if nobody signs in.
     */
    public function remind(): void
    {
        echo $this->Notification_model->sendOverdueReminders() . " overdue reminder(s) sent.\n";
    }
}
