<?php

use App\Controllers\TestController;

$router->get('/api/test', [TestController::class, 'index']);
