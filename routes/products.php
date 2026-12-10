<?php

declare(strict_types=1);

Flight::route('GET /products', ['ProductController', 'index']);
Flight::route('GET /products', ['ProductController', 'index']);
Flight::route('GET /products/@id:[0-9]+', ['ProductController', 'show']);