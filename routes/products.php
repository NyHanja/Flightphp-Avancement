<?php

declare(strict_types=1);

Flight::route('GET /products', ['ProductController', 'index']);