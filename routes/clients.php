<?php

declare(strict_types=1);

Flight::route('GET /clients', ['ClientController', 'index']);
Flight::route('GET /clients/create', ['ClientController', 'createForm']);
Flight::route('POST /clients', ['ClientController', 'store']);
Flight::route('GET /clients/@id:[0-9]+', ['ClientController', 'show']);
Flight::route('GET /clients/@id:[0-9]+/edit', ['ClientController', 'editForm']);
Flight::route('POST /clients/@id:[0-9]+', ['ClientController', 'update']);
Flight::route('POST /clients/@id:[0-9]+/delete', ['ClientController', 'delete']);