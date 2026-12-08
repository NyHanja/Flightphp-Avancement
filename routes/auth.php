<?php

// Routes d'authentification : fichier du MEMBRE 2.

Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);

// À venir : GET/POST /login, POST /logout