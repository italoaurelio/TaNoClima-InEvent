<?php

// Rotas do usuário
$router->post('/register', [$authController, 'register']);
$router->get('/me', [$authController, 'showMe']);

// Auth
$router->post('/login', [$authController, 'login']);
$router->post('/logout', [$authController, 'logout']);

// Eventos
$router->get('/events', [$eventController, 'index']);
$router->post('/events', [$eventController, 'store']);
$router->get('/events/{id}', fn($id) => $eventController->show((int) $id));
$router->put('/events/{id}', fn($id) => $eventController->update((int) $id));
$router->delete('/events/{id}', fn($id) => $eventController->destroy((int) $id));
$router->get('/events/{id}/weather', fn($id) => $eventController->weather((int) $id));

// Geocoding
$router->get('/locations/search', [$locationController, 'search']);