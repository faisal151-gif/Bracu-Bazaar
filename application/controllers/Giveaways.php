<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R14: Free Giveaway Corner.
 * @see SRS R14
 */
class Giveaways extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Giveaway_model']);
    }

    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): Giveaway_model
    {
        $this->load->model('Giveaway_model');
        return $this->Giveaway_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f14_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f14_flash']) || !is_array($_SESSION['f14_flash'])) {
            return null;
        }
        $flash = $_SESSION['f14_flash'];
        unset($_SESSION['f14_flash']);
        return $flash;
    }

    public function index(): void
    {
        $this->renderView('giveaway/index', [
            'title' => 'Free Giveaway Corner',
            'giveaways' => $this->model()->all(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $model = $this->model();
        $items = $model->availableItems((int)$_SESSION['user_id']);
        $error = null;
        $data = [
            'item_id' => (int)($_POST['item_id'] ?? 0),
            'pickup_location' => trim((string)($_POST['pickup_location'] ?? '')),
        ];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrfToken()) {
                $error = 'Request verification failed. Please try again.';
            } elseif ($data['item_id'] < 1) {
                $error = 'Choose an available item listed as a giveaway.';
            } elseif (strlen($data['pickup_location']) > 150) {
                $error = 'Pickup location must be 150 characters or fewer.';
            } else {
                try {
                    $id = $model->create((int)$_SESSION['user_id'], $data);
                    $this->redirectTo('/f14/' . $id);
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }
        $this->renderView('giveaway/create', [
            'title' => 'Offer an Item for Free',
            'items' => $items,
            'form' => $data,
            'error' => $error,
        ]);
    }

    public function detail(int $id): void
    {
        $giveaway = $this->model()->findById($id);
        if (!$giveaway) {
            http_response_code(404);
        }
        $this->renderView('giveaway/detail', [
            'title' => 'Giveaway Listing',
            'giveaway' => $giveaway,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function update(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $pickupLocation = trim((string)($_POST['pickup_location'] ?? ''));
        if (strlen($pickupLocation) > 150) {
            $this->renderView('giveaway/detail', [
                'title' => 'Giveaway Listing',
                'giveaway' => $this->model()->findById($id),
                'error' => 'Pickup location must be 150 characters or fewer.',
            ]);
            return;
        }
        if (!$this->model()->updatePickupLocation($id, (int)$_SESSION['user_id'], $pickupLocation)) {
            http_response_code(404);
            echo 'Available giveaway not found or you do not own it.';
            return;
        }
        $this->setFlash('success', 'Pickup location updated.');
        $this->redirectTo('/f14/' . $id);
    }

    public function claim(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f14/' . $id);
        }
        try {
            $this->model()->claim($id, (int)$_SESSION['user_id']);
            $this->setFlash('success', 'You claimed this item. The owner will complete the handover.');
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f14/' . $id);
    }

    public function complete(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f14/' . $id);
        }
        try {
            $this->model()->completeHandover($id, (int)$_SESSION['user_id']);
            $this->setFlash('success', 'Handover complete; the item is now recorded under the recipient.');
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f14/' . $id);
    }

    public function withdraw(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f14/' . $id);
        }
        if (!$this->model()->withdraw($id, (int)$_SESSION['user_id'])) {
            $this->setFlash('danger', 'Only an available giveaway you own can be withdrawn.');
        } else {
            $this->setFlash('info', 'The giveaway was withdrawn.');
        }
        $this->redirectTo('/f14/' . $id);
    }

    public function delete(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        if (!$this->model()->deleteOwned($id, (int)$_SESSION['user_id'])) {
            http_response_code(404);
            echo 'Giveaway not found or you do not own it.';
            return;
        }
        $this->redirectTo('/f14');
    }
}
