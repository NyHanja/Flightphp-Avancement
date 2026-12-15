<?php

declare(strict_types=1);

Flight::route('GET /admin/journal', ['AdminJournalController', 'index']);