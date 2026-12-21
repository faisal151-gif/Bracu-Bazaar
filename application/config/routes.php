<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING (BRACU Bazaar — CodeIgniter 3)
| -------------------------------------------------------------------------
*/
$route['default_controller'] = 'home';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Home & Authentication
$route['login']['GET']         = 'auth/login';
$route['login']['POST']        = 'auth/login';
$route['register']['GET']      = 'auth/register';
$route['register']['POST']     = 'auth/register';
$route['logout']['GET']        = 'auth/logout';

// User Profile (view & edit info / password)
$route['profile']['GET']       = 'profile/index';
$route['profile/edit']['GET']  = 'profile/edit';
$route['profile/edit']['POST'] = 'profile/edit';

// F1 - Listings
$route['f1']['GET']                    = 'listings/index';
$route['f1/create']['GET']             = 'listings/create';
$route['f1/create']['POST']            = 'listings/create';
$route['f1/(:num)']['GET']             = 'listings/detail/$1';
$route['f1/(:num)/update']['POST']     = 'listings/update/$1';
$route['f1/(:num)/delete']['POST']     = 'listings/delete/$1';

// F2 - Course Book Catalog
$route['f2']['GET']                    = 'catalog/index';
$route['f2/add-course']['POST']        = 'catalog/addCourse';

// F3 - Search
$route['f3']['GET']                    = 'search/index';

// F4 - Price Suggestion
$route['f4']['GET']                    = 'price_suggestion/index';

// F5 - Wishlist
$route['f5']['GET']                    = 'wishlist/index';
$route['f5/add/(:num)']['POST']        = 'wishlist/add/$1';
$route['f5/remove/(:num)']['POST']     = 'wishlist/remove/$1';
$route['f5/dismiss/(:num)']['POST']    = 'wishlist/dismiss/$1';

// F6 - Offers & Negotiation
$route['f6']['GET']                    = 'offers/index';
$route['f6/create']['POST']            = 'offers/create';
$route['f6/(:num)/accept']['POST']     = 'offers/accept/$1';
$route['f6/(:num)/counter']['POST']    = 'offers/counter/$1';
$route['f6/(:num)/reject']['POST']     = 'offers/reject/$1';
$route['f6/(:num)/withdraw']['POST']   = 'offers/withdraw/$1';

// F7 - Chat / Messages
$route['f7']['GET']                    = 'messages/index';
$route['f7/start']['POST']             = 'messages/start';
$route['f7/(:num)/send']['POST']       = 'messages/send/$1';

// F8 - Meetups
$route['f8']['GET']                    = 'meetups/index';
$route['f8/propose']['POST']           = 'meetups/propose';
$route['f8/(:num)/confirm']['POST']    = 'meetups/confirm/$1';
$route['f8/(:num)/reschedule']['POST'] = 'meetups/reschedule/$1';
$route['f8/(:num)/decline']['POST']    = 'meetups/decline/$1';
$route['f8/(:num)/cancel']['POST']     = 'meetups/cancel/$1';

// F9 - Wanted Board
$route['f9']['GET']                    = 'wanted/index';
$route['f9/create']['POST']            = 'wanted/create';
$route['f9/(:num)/respond']['POST']    = 'wanted/respond/$1';
$route['f9/(:num)/status']['POST']     = 'wanted/setStatus/$1';

// F10 - Transactions & Receipts
$route['f10']['GET']                         = 'transactions/index';
$route['f10/create']['POST']                 = 'transactions/create';
$route['f10/receipt']['GET']                 = 'transactions/receipt';
$route['f10/receipt/([A-Za-z0-9\-]+)']['GET'] = 'transactions/receiptByNo/$1';

// F11 - Lost & Found
$route['f11']['GET']                   = 'lost_found/index';
$route['f11/create']['GET']            = 'lost_found/create';
$route['f11/create']['POST']           = 'lost_found/create';
$route['f11/(:num)']['GET']            = 'lost_found/detail/$1';
$route['f11/(:num)/update']['POST']    = 'lost_found/update/$1';
$route['f11/(:num)/delete']['POST']    = 'lost_found/delete/$1';
$route['f11/(:num)/match']['POST']     = 'lost_found/proposeMatch/$1';
$route['f11/match/(:num)/respond']['POST'] = 'lost_found/respondMatch/$1';

// F12 - Lending
$route['f12']['GET']                   = 'lending/index';
$route['f12/create']['GET']            = 'lending/create';
$route['f12/create']['POST']           = 'lending/create';
$route['f12/(:num)']['GET']            = 'lending/detail/$1';
$route['f12/(:num)/update']['POST']    = 'lending/update/$1';
$route['f12/(:num)/delete']['POST']    = 'lending/delete/$1';
$route['f12/(:num)/request']['POST']  = 'lending/request/$1';
$route['f12/(:num)/respond']['POST']  = 'lending/respond/$1';
$route['f12/(:num)/return']['POST']   = 'lending/markReturned/$1';
$route['f12/(:num)/close']['POST']    = 'lending/close/$1';
$route['f12/(:num)/reopen']['POST']   = 'lending/reopen/$1';

// F13 - Book Swaps
$route['f13']['GET']                   = 'book_swaps/index';
$route['f13/create']['GET']            = 'book_swaps/create';
$route['f13/create']['POST']           = 'book_swaps/create';
$route['f13/(:num)']['GET']            = 'book_swaps/detail/$1';
$route['f13/(:num)/update']['POST']    = 'book_swaps/update/$1';
$route['f13/(:num)/delete']['POST']    = 'book_swaps/delete/$1';
$route['f13/(:num)/respond']['POST']   = 'book_swaps/respond/$1';
$route['f13/(:num)/responses']['POST'] = 'book_swaps/createResponse/$1';
$route['f13/(:num)/responses/(:num)']['POST'] = 'book_swaps/decideResponse/$1/$2';
$route['f13/(:num)/complete']['POST']  = 'book_swaps/confirmCompletion/$1';

// F14 - Giveaways
$route['f14']['GET']                   = 'giveaways/index';
$route['f14/create']['GET']            = 'giveaways/create';
$route['f14/create']['POST']           = 'giveaways/create';
$route['f14/(:num)']['GET']            = 'giveaways/detail/$1';
$route['f14/(:num)/update']['POST']    = 'giveaways/update/$1';
$route['f14/(:num)/delete']['POST']    = 'giveaways/delete/$1';
$route['f14/(:num)/claim']['POST']     = 'giveaways/claim/$1';
$route['f14/(:num)/complete']['POST']  = 'giveaways/complete/$1';
$route['f14/(:num)/withdraw']['POST']  = 'giveaways/withdraw/$1';

// F15 - Sale Events
$route['f15']['GET']                   = 'sale_events/index';
$route['f15/create']['GET']            = 'sale_events/create';
$route['f15/create']['POST']           = 'sale_events/create';
$route['f15/(:num)']['GET']            = 'sale_events/detail/$1';
$route['f15/(:num)/update']['POST']    = 'sale_events/update/$1';
$route['f15/(:num)/delete']['POST']    = 'sale_events/delete/$1';
$route['f15/(:num)/items']['POST']     = 'sale_events/addItem/$1';
$route['f15/(:num)/items/(:num)/remove']['POST'] = 'sale_events/removeItem/$1/$2';

// F16 - Ratings & Seller Reputation
$route['f16']['GET']                   = 'reviews/index';
$route['f16/(:num)/review']['POST']    = 'reviews/create/$1';
$route['f16/user/(:num)']['GET']       = 'reviews/profile/$1';

// F17 - Report & Flag System
$route['f17']['GET']                   = 'reports/index';
$route['f17/create']['POST']           = 'reports/create';

// F18 - Admin Moderation Panel
$route['f18']['GET']                                    = 'admin/index';
$route['f18/reports/(:num)']['POST']                    = 'admin/decideReport/$1';
$route['f18/listings']['GET']                           = 'admin/listings';
$route['f18/listings/(:num)']['POST']                   = 'admin/moderateListing/$1';
$route['f18/users']['GET']                              = 'admin/users';
$route['f18/users/(:num)']['POST']                      = 'admin/moderateUser/$1';
$route['f18/settings']['GET']                           = 'admin/settings';
$route['f18/settings/([a-z_]+)/add']['POST']            = 'admin/addSetting/$1';
$route['f18/settings/([a-z_]+)/(:num)/toggle']['POST']  = 'admin/toggleSetting/$1/$2';
$route['f18/logs']['GET']                               = 'admin/logs';
$route['f18/data']['GET']                               = 'admin/data';

// F19 - Recommendations & Trending
$route['f19']['GET']                   = 'recommendations/index';
$route['f19/clear-history']['POST']    = 'recommendations/clearHistory';

// F20 - Notification Center
$route['f20']['GET']                   = 'notifications/index';
$route['f20/(:num)/open']['GET']       = 'notifications/open/$1';
$route['f20/(:num)/read']['POST']      = 'notifications/read/$1';
$route['f20/read-all']['POST']         = 'notifications/readAll';
$route['f20/preferences']['POST']      = 'notifications/preferences';
$route['remind']['CLI']                = 'notifications/remind';

// Keep this last. Only the addresses above exist: without it CodeIgniter would also accept
// /controller/method, e.g. a plain link to /offers/accept/1 that skips the CSRF check.
$route['(.+)'] = 'home/notFound';
