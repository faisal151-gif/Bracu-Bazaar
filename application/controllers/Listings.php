<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F1: Item Listing Management (post, view, edit, change status, delete).
 * Also used by F4: the "Suggest price" button on the post form.
 */
class Listings extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Listing_model', 'Wishlist_model', 'Site_list_model', 'Review_model', 'Item_view_model']);
    }

    private function listings(): Listing_model
    {
        $this->load->model('Listing_model');
        return $this->Listing_model;
    }

    private function wishlist(): Wishlist_model
    {
        $this->load->model('Wishlist_model');
        return $this->Wishlist_model;
    }

    // list of listings (all, or only mine with ?mine=1, optional ?status=)
    public function index(): void
    {
        $mine = isset($_GET['mine']) && $_GET['mine'] === '1';
        $status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
        if (!in_array($status, Listing_model::STATUSES, true)) {
            $status = '';
        }

        $userId = null;
        if ($mine) {
            $this->requireAuth();
            $userId = (int)$_SESSION['user_id'];
        }

        $this->renderView('listings/index', [
            'title' => 'Item Listings',
            'items' => $this->listings()->all($userId, $status),
            'mine' => $mine,
            'status' => $status,
            'statuses' => Listing_model::STATUSES,
        ]);
    }

    // post a new item
    public function create(): void
    {
        $this->requireAuth();
        $listings = $this->listings();
        $error = null;
        $suggestion = null;
        $data = $this->formData(null);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrfToken()) {
                $error = 'Request verification failed. Please try again.';
            } elseif (isset($_POST['suggest'])) {
                // F4: "Suggest price" button -> look at similar sold items
                $suggestion = $listings->suggestPrice($data['category'], $data['course_code'], $data['item_condition']);
                if ($suggestion['found']) {
                    $data['listing_type'] = 'sell';
                    $data['price'] = (string)(int)$suggestion['suggested'];
                }
            } else {
                $error = $this->validate($data, false);
                if ($error === null) {
                    $data = $this->normalise($data);
                    $id = $listings->create((int)$_SESSION['user_id'], $data);
                    $this->redirectTo('/f1/' . $id);
                }
            }
        }

        $this->renderView('listings/create', $this->formViewData([
            'title' => 'Post an Item',
            'data' => $data,
            'error' => $error,
            'suggestion' => $suggestion,
        ]));
    }

    // one listing
    public function detail(int $id): void
    {
        $item = $this->listings()->find($id);
        $isOwner = $item && (int)$item['user_id'] === $this->currentUserId();

        // F17/F18: hidden and removed listings can only be opened by the owner and by administrators
        if ($item && $item['moderation'] !== 'visible' && !$isOwner && !$this->isAdmin()) {
            $item = null;
        }
        if (!$item) {
            $this->setStatus(404);
        } elseif (!$isOwner) {
            $this->Item_view_model->record($id, $this->currentUserId()); // F19
        }

        $inWishlist = false;
        if ($item && !empty($_SESSION['user_id'])) {
            $inWishlist = $this->wishlist()->exists((int)$_SESSION['user_id'], $id);
        }

        $this->renderView('listings/detail', $this->formViewData([
            'title' => $item ? $item['title'] : 'Listing not found',
            'item' => $item,
            'data' => $item ? $this->formData($item) : [],
            'inWishlist' => $inWishlist,
            'reputation' => $item ? $this->Review_model->reputation((int)$item['user_id']) : null, // F16
        ]));
    }

    // save changes (owner only)
    public function update(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $listings = $this->listings();
        $item = $listings->find($id);
        if (!$item || (int)$item['user_id'] !== (int)$_SESSION['user_id']) {
            http_response_code(404);
            echo 'Listing not found or you do not own it.';
            return;
        }
        if ($item['moderation'] === 'removed') {
            http_response_code(403);
            echo 'This listing was removed by an administrator and cannot be edited.';
            return;
        }

        $data = $this->formData(null);
        $error = $this->validate($data, true, $item['category']);
        if ($error !== null) {
            $this->renderView('listings/detail', $this->formViewData([
                'title' => $item['title'],
                'item' => $item,
                'data' => $data,
                'error' => $error,
                'inWishlist' => false,
                'reputation' => $this->Review_model->reputation((int)$item['user_id']),
            ]));
            return;
        }

        $data = $this->normalise($data);
        $listings->update($id, (int)$_SESSION['user_id'], $data);

        // F5: tell the people who saved this item that something changed
        $shortTitle = strlen($data['title']) > 60 ? substr($data['title'], 0, 60) . '...' : $data['title'];
        $oldPrice = round((float)$item['price'], 2);
        $newPrice = round((float)$data['price'], 2);
        if ($data['listing_type'] === 'sell' && $item['listing_type'] === 'sell' && $oldPrice !== $newPrice) {
            if ($newPrice < $oldPrice) {
                $message = 'Price drop! "' . $shortTitle . '" is now Tk ' . number_format($newPrice, 2) . ' (was Tk ' . number_format($oldPrice, 2) . ').';
            } else {
                $message = 'Price changed: "' . $shortTitle . '" is now Tk ' . number_format($newPrice, 2) . ' (was Tk ' . number_format($oldPrice, 2) . ').';
            }
            $this->wishlist()->notifyWatchers($id, (int)$_SESSION['user_id'], substr($message, 0, 255));
        }
        if ($item['status'] !== $data['status']) {
            $message = '"' . $shortTitle . '" is now ' . $data['status'] . '.';
            $this->wishlist()->notifyWatchers($id, (int)$_SESSION['user_id'], substr($message, 0, 255));
        }

        $this->redirectTo('/f1/' . $id);
    }

    // delete (owner only)
    public function delete(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $listings = $this->listings();
        $item = $listings->find($id);
        if (!$item || (int)$item['user_id'] !== (int)$_SESSION['user_id']) {
            http_response_code(404);
            echo 'Listing not found or you do not own it.';
            return;
        }
        $listings->delete($id, (int)$_SESSION['user_id']);
        $this->redirectTo('/f1?mine=1');
    }

    // ---------- small helpers ----------

    private function post(string $key, string $default = ''): string
    {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
    }

    /** Values for the form: from an existing item, or from what was posted. */
    private function formData(?array $item): array
    {
        if ($item !== null) {
            return [
                'title' => (string)$item['title'],
                'description' => (string)($item['description'] ?? ''),
                'category' => (string)$item['category'],
                'course_code' => (string)($item['course_code'] ?? ''),
                'item_condition' => (string)$item['item_condition'],
                'listing_type' => (string)$item['listing_type'],
                'price' => (string)$item['price'],
                'image' => (string)($item['image'] ?? ''),
                'status' => (string)$item['status'],
                'sold_price' => $item['sold_price'] === null ? '' : (string)$item['sold_price'],
            ];
        }
        return [
            'title' => $this->post('title'),
            'description' => $this->post('description'),
            'category' => $this->post('category', 'Book'),
            'course_code' => $this->post('course_code'),
            'item_condition' => $this->post('item_condition', 'Good'),
            'listing_type' => $this->post('listing_type', 'sell'),
            'price' => $this->post('price'),
            'image' => $this->post('image'),
            'status' => $this->post('status', 'available'),
            'sold_price' => $this->post('sold_price'),
        ];
    }

    private function formViewData(array $extra): array
    {
        return array_merge([
            'courses' => $this->listings()->courses(),
            'categories' => $this->Site_list_model->names('categories', $extra['data']['category'] ?? ''),
            'conditions' => Listing_model::CONDITIONS,
            'types' => Listing_model::TYPES,
            'statuses' => Listing_model::STATUSES,
            'error' => null,
            'suggestion' => null,
        ], $extra);
    }

    private function validate(array $d, bool $updating, string $currentCategory = ''): ?string
    {
        if ($d['title'] === '') {
            return 'Title is required.';
        }
        if (strlen($d['title']) > 150) {
            return 'Title must be 150 characters or fewer.';
        }
        if (!in_array($d['category'], $this->Site_list_model->names('categories', $currentCategory), true)) {
            return 'Choose a category.';
        }
        if ($d['course_code'] !== '' && !$this->listings()->courseExists($d['course_code'])) {
            return 'Choose a valid course.';
        }
        if (!in_array($d['item_condition'], Listing_model::CONDITIONS, true)) {
            return 'Choose a condition.';
        }
        if (!in_array($d['listing_type'], Listing_model::TYPES, true)) {
            return 'Choose a listing type.';
        }
        if ($d['listing_type'] === 'sell') {
            if (!is_numeric($d['price']) || (float)$d['price'] <= 0 || (float)$d['price'] > 99999999) {
                return 'Enter a price greater than 0 for an item that is for sale.';
            }
        }
        if (strlen($d['image']) > 255) {
            return 'Image URL must be 255 characters or fewer.';
        }
        if ($d['image'] !== '' && filter_var($d['image'], FILTER_VALIDATE_URL) === false) {
            return 'Image must be a valid URL.';
        }
        if ($updating) {
            if (!in_array($d['status'], Listing_model::STATUSES, true)) {
                return 'Choose a valid status.';
            }
            if ($d['status'] === 'sold' && $d['sold_price'] !== '') {
                if (!is_numeric($d['sold_price']) || (float)$d['sold_price'] < 0 || (float)$d['sold_price'] > 99999999) {
                    return 'Enter a valid sold price.';
                }
            }
        }
        return null;
    }

    /** Fix up values after validation (free/swap/lend items cost 0, sold price defaults to the asking price). */
    private function normalise(array $d): array
    {
        if ($d['listing_type'] !== 'sell') {
            $d['price'] = '0';
        }
        if ($d['sold_price'] === '') {
            $d['sold_price'] = $d['price'];
        }
        return $d;
    }
}
