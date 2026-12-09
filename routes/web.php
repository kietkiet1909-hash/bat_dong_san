<?php
declare(strict_types=1);

return static function (
    ListingController $listing,
    AuthController $auth,
    AccountController $account,
    AdminController $admin
): array {
    return [
        'home' => [$listing, 'home'], 'listings' => [$listing, 'index'], 'property' => [$listing, 'show'],
        'create-listing' => [$listing, 'create'], 'edit-listing' => [$listing, 'edit'],
        'delete-listing' => [$listing, 'delete'], 'my-listings' => [$listing, 'myListings'],
        'favorites' => [$listing, 'favorites'], 'favorite' => [$listing, 'favorite'], 'inquiry' => [$listing, 'inquiry'],
        'login' => [$auth, 'login'], 'register' => [$auth, 'register'], 'logout' => [$auth, 'logout'],
        'forgot' => [$auth, 'forgot'], 'reset' => [$auth, 'reset'],
        'account' => [$account, 'dashboard'], 'profile' => [$account, 'profile'],
        'change-password' => [$account, 'password'], 'inquiries' => [$account, 'inquiries'],
        'admin' => [$admin, 'dashboard'], 'admin-listings' => [$admin, 'listings'],
        'admin-listing-status' => [$admin, 'setListingStatus'], 'admin-users' => [$admin, 'users'],
        'admin-user-status' => [$admin, 'setUserStatus'],
    ];
};
