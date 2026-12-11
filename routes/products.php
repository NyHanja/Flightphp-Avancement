<?php

declare(strict_types=1);

Flight::route('GET /products', ['ProductController', 'index']);
Flight::route('GET /products/create', ['ProductController', 'createForm']);
Flight::route('POST /products', ['ProductController', 'store']);
Flight::route('GET /products/@id:[0-9]+', ['ProductController', 'show']);
Flight::route('GET /products/@id:[0-9]+/edit', ['ProductController', 'editForm']);
Flight::route('POST /products/@id:[0-9]+', ['ProductController', 'update']);

Flight::route('GET /categories', ['CategoryController', 'index']);
Flight::route('POST /categories', ['CategoryController', 'store']);
Flight::route('GET /categories/@id:[0-9]+/edit', ['CategoryController', 'editForm']);
Flight::route('POST /categories/@id:[0-9]+', ['CategoryController', 'update']);