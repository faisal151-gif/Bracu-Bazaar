<?php
declare(strict_types=1);

use App\Core\Router;

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/app/Core/Model.php';
require_once dirname(__DIR__) . '/app/Core/Controller.php';
require_once dirname(__DIR__) . '/app/Core/Router.php';
require_once dirname(__DIR__) . '/app/Core/FeaturePageController.php';
require_once dirname(__DIR__) . '/app/Models/TableModel.php';

$router = new Router(databaseConnection());
$router->get('/', 'HomeController@index');
$router->get('/login', 'AuthController@login');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@register');
$router->post('/register', 'AuthController@register');
$router->get('/logout', 'AuthController@logout');
$router->get('/f1', 'ListingController@index');
$router->get('/f2', 'CatalogController@index');
$router->get('/f3', 'SearchController@index');
$router->get('/f4', 'PriceSuggestionController@index');
$router->get('/f5', 'WishlistController@index');
$router->get('/f6', 'OfferController@index');
$router->get('/f7', 'MessageController@index');
$router->get('/f8', 'MeetupController@index');
$router->get('/f9', 'WantedController@index');
$router->get('/f10', 'TransactionController@index');
$router->get('/f11', 'LostFoundController@index');
$router->get('/f11/create', 'LostFoundController@create');
$router->post('/f11/create', 'LostFoundController@create');
$router->get('/f11/([0-9]+)', 'LostFoundController@detail');
$router->post('/f11/([0-9]+)/update', 'LostFoundController@update');
$router->post('/f11/([0-9]+)/delete', 'LostFoundController@delete');
$router->get('/f12', 'LendingController@index');
$router->get('/f12/create', 'LendingController@create');
$router->post('/f12/create', 'LendingController@create');
$router->get('/f12/([0-9]+)', 'LendingController@detail');
$router->post('/f12/([0-9]+)/update', 'LendingController@update');
$router->post('/f12/([0-9]+)/delete', 'LendingController@delete');
$router->get('/f13', 'BookSwapController@index');
$router->get('/f13/create', 'BookSwapController@create');
$router->post('/f13/create', 'BookSwapController@create');
$router->get('/f13/([0-9]+)', 'BookSwapController@detail');
$router->post('/f13/([0-9]+)/update', 'BookSwapController@update');
$router->post('/f13/([0-9]+)/delete', 'BookSwapController@delete');
$router->get('/f14', 'GiveawayController@index');
$router->get('/f14/create', 'GiveawayController@create');
$router->post('/f14/create', 'GiveawayController@create');
$router->get('/f14/([0-9]+)', 'GiveawayController@detail');
$router->post('/f14/([0-9]+)/update', 'GiveawayController@update');
$router->post('/f14/([0-9]+)/delete', 'GiveawayController@delete');
$router->get('/f15', 'SaleEventController@index');
$router->get('/f15/create', 'SaleEventController@create');
$router->post('/f15/create', 'SaleEventController@create');
$router->get('/f15/([0-9]+)', 'SaleEventController@detail');
$router->post('/f15/([0-9]+)/update', 'SaleEventController@update');
$router->post('/f15/([0-9]+)/delete', 'SaleEventController@delete');
$router->get('/f16', 'ReviewController@index');
$router->get('/f17', 'ReportController@index');
$router->get('/f18', 'AdminController@index');
$router->get('/f19', 'RecommendationController@index');
$router->get('/f20', 'NotificationController@index');
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');


