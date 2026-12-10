<?php

declare(strict_types=1);

Flight::route('GET /orders', ['OrderController', 'index']);
Flight::route('GET /orders/create', ['OrderController', 'createForm']);
Flight::route('POST /orders', ['OrderController', 'store']);