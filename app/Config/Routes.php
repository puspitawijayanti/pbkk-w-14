<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------------------------------------------------------------- Public
$routes->get('/', 'HomeController::index');
$routes->get('cara-beli', 'HomeController::howToBuy');
$routes->get('bantuan', 'HomeController::help');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------------------------------------------------------------- Authentication
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout');
$routes->get('forgot-password', 'AuthController::forgot');
$routes->post('auth/forgot', 'AuthController::processForgot');
$routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
$routes->post('auth/reset', 'AuthController::processReset');

// Redirect ke dashboard sesuai role
$routes->get('dashboard', 'DashboardController::redirect', ['filter' => 'auth']);

// ---------------------------------------------------------------- Customer
$routes->group('customer', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::customer');
    $routes->get('checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->post('payments', 'PaymentController::store');
    $routes->get('payments/(:segment)', 'PaymentController::show/$1');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulate/$1');
    $routes->get('payments/(:segment)/receipt', 'PaymentController::receipt/$1');
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
    $routes->post('bookings/(:segment)/email', 'ETicketController::email/$1');
    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile', 'ProfileController::update');
    $routes->post('profile/password', 'ProfileController::password');
});

// Webhook payment gateway: tanpa sesi & CSRF, wajib signature
$routes->post('webhooks/payment', 'PaymentController::webhook');

// ---------------------------------------------------------------- Management portal
$routes->group('admin', ['filter' => 'auth', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index', ['filter' => 'role:admin,organizer,officer']);

    // Users (admin)
    $routes->group('users', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('/', 'UserController::index');
        $routes->get('new', 'UserController::new');
        $routes->post('/', 'UserController::create');
        $routes->get('(:num)/edit', 'UserController::edit/$1');
        $routes->match(['post', 'put'], '(:num)', 'UserController::update/$1');
        $routes->post('(:num)/toggle', 'UserController::toggle/$1');
        $routes->match(['post', 'delete'], '(:num)/delete', 'UserController::delete/$1');
    });

    // Event categories (admin)
    $routes->group('event-categories', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('/', 'EventCategoryController::index');
        $routes->post('/', 'EventCategoryController::save');
        $routes->post('(:num)/delete', 'EventCategoryController::delete/$1');
    });

    // Events & ticket categories (admin, organizer)
    $routes->group('events', ['filter' => 'role:admin,organizer'], static function ($routes) {
        $routes->get('/', 'EventController::index');
        $routes->get('new', 'EventController::new');
        $routes->post('/', 'EventController::create');
        $routes->get('(:num)/edit', 'EventController::edit/$1');
        $routes->match(['post', 'put'], '(:num)', 'EventController::update/$1');
        $routes->match(['post', 'delete'], '(:num)/delete', 'EventController::delete/$1');
        $routes->post('(:num)/status', 'EventController::status/$1');
        $routes->post('(:num)/officers', 'EventController::officers/$1');

        $routes->get('(:num)/tickets', 'TicketController::index/$1');
        $routes->post('(:num)/tickets', 'TicketController::save/$1');
        $routes->post('(:num)/tickets/(:num)/delete', 'TicketController::delete/$1/$2');
    });

    // Transaksi (admin, organizer)
    $routes->group('', ['filter' => 'role:admin,organizer'], static function ($routes) {
        $routes->get('bookings', 'BookingController::index');
        $routes->get('bookings/(:segment)', 'BookingController::show/$1');
        $routes->get('payments', 'PaymentController::index');
        $routes->post('payments/(:num)/confirm', 'PaymentController::confirm/$1');
        $routes->get('e-tickets', 'ETicketController::index');
        $routes->post('e-tickets/(:num)/cancel', 'ETicketController::cancel/$1');
        $routes->get('reports', 'ReportController::index');
        $routes->get('reports/export/(:segment)/(:segment)', 'ReportController::export/$1/$2');
    });

    // Check-in (admin, organizer, officer)
    $routes->group('checkin', ['filter' => 'role:admin,organizer,officer'], static function ($routes) {
        $routes->get('/', 'CheckinController::index');
        $routes->post('validate', 'CheckinController::validateQr');
        $routes->get('recap/(:num)', 'CheckinController::recap/$1');
    });

    $routes->get('settings', 'SettingsController::index', ['filter' => 'role:admin']);
    $routes->post('settings', 'SettingsController::save', ['filter' => 'role:admin']);
    $routes->get('activity-logs', 'SettingsController::logs', ['filter' => 'role:admin']);
});
