<?php


Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);

Flight::route('GET /login', ['AuthController', 'showLogin']);
Flight::route('POST /login', ['AuthController', 'postLogin']);

Flight::route('POST /logout', ['AuthController', 'logout']);

Flight::route('GET /test-gerant', function () {
    Auth::requireRole(['gerant', 'admin']);
    echo 'Page réservée au gérant et à l\'admin';
});

Flight::route('GET /test-connecte', function () {
    Auth::requireRole(['vendeur', 'gerant', 'admin']);
    echo 'Page pour tous les connectés';
});

Flight::route('GET /users', ['UserController', 'index']);

Flight::route('GET /profile', ['ProfileController', 'show']);
Flight::route('POST /profile', ['ProfileController', 'updateInfo']);
Flight::route('POST /profile/password', ['ProfileController', 'updatePassword']);

Flight::route('POST /users/@id:[0-9]+/role', ['UserController', 'changeRole']);

Flight::route('GET /dashboard', ['DashboardController', 'index']);

Flight::route('GET /forgot-password', ['PasswordResetController', 'showForgot']);
Flight::route('POST /forgot-password', ['PasswordResetController', 'postForgot']);
Flight::route('GET /reset-password/@token:[a-f0-9]{64}', ['PasswordResetController', 'showReset']);
Flight::route('POST /reset-password/@token:[a-f0-9]{64}', ['PasswordResetController', 'postReset']);

Flight::route('GET /verify-email/@token:[a-f0-9]{64}', ['EmailVerificationController', 'show']);
Flight::route('POST /verify-email/@token:[a-f0-9]{64}', ['EmailVerificationController', 'confirm']);
Flight::route('POST /verify-email/resend', ['EmailVerificationController', 'resend']);

Flight::route('GET /preferences', ['PreferenceController', 'show']);
Flight::route('POST /preferences', ['PreferenceController', 'save']);

Flight::route('GET /ping', function () {
    Flight::halt(204); //reponse correcte, sans contenu
});