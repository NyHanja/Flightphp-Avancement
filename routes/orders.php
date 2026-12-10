<?php

declare(strict_types=1);

Flight::route('GET /orders', ['OrderController', 'index']);
Flight::route('GET /orders/create', ['OrderController', 'createForm']);
Flight::route('POST /orders', ['OrderController', 'store']);
Flight::route('GET /orders/@id:[0-9]+', ['OrderController', 'show']);
Flight::route('POST /orders/@id:[0-9]+/lines', ['OrderController', 'addLine']);
Flight::route('POST /orders/@id:[0-9]+/lines/@lineId:[0-9]+/update', ['OrderController', 'updateLine']);
Flight::route('POST /orders/@id:[0-9]+/lines/@lineId:[0-9]+/delete', ['OrderController', 'deleteLine']);
Flight::route('POST /orders/@id:[0-9]+/statut', ['OrderController', 'changeStatut']);