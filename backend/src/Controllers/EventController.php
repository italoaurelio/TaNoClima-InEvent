<?php

namespace App\Controllers;

use App\Repositories\EventRepository;
use App\Http\Request;
use App\Http\Response;
use App\Http\Auth;
use App\Services\WeatherService;
use DateTime;

class EventController
{
    public function __construct(private EventRepository $eventRepository, private WeatherService $weatherService) {
    }

    public function index() :void // Traz dados de eventos
    {
        $userId = Auth::requireUser();
        Response::json($this->eventRepository->findAllByUser($userId), 200);
    }

    public function store() :void
    {
        $userId = Auth::requireUser();
        $body = Request::body();

        $name = trim($body['name'] ?? '');
        $city = trim($body['city'] ?? '');
        $lat = $body['lat'] ?? '';
        $lon = $body['lon'] ?? '';
        $starts_at = trim($body['starts_at'] ?? '');

        $date = DateTime::createFromFormat('Y-m-d H:i', $starts_at); // Tenta criar data a partir do que o usuário enviou

        $errors = [];

        if ($name === '') {
            $errors['name'] = "Nome é obrigatório!";
        }

        if ($city === '') {
            $errors['city'] = "Cidade é obrigatório!";
        }

        if (!is_numeric($lat) || $lat === '' || $lat > 90 || $lat < -90 ) {
            $errors['latitude'] = "Valor faltando ou inválido para latitude";
        }

        if (!is_numeric($lon) || $lon === '' || $lon > 180 || $lon < -180) {
            $errors['longitude'] = "Valor faltando ou inválido para longitude";
        }

        if (!$date) {
            $errors['date'] = "Data mal formatada ou inválida";
        }

        if ($errors !== []) {
            Response::json(['errors' => $errors], 422);
            return;
        }

        $idEvento = $this->eventRepository->create($userId, $name, $city, $lat, $lon, $starts_at);
        Response::json([
            'message' => "Evento criado com sucesso",
            'idEvento' => $idEvento
        ], 201);
    }

    public function show(int $eventId) :void
    {
        $userId = Auth::requireUser();
        $event = $this->eventRepository->findByIdForUser($eventId, $userId);

        if (!$event) {
            Response::json([
                'error' => "Evento não existe"
            ], 404);
            return;
        }

        Response::json($event, 200);
    }

    public function update(int $eventId) :void
    {
        $userId = Auth::requireUser();
        $body = Request::body();

        $event = $this->eventRepository->findByIdForUser($eventId, $userId);

        if (!$event) {
            Response::json([
                'error' => "Evento não existe"
            ], 404);
            return;
        }

        $name = trim($body['name'] ?? $event['name']);
        $city = trim($body['city'] ?? $event['location_name']);
        $lat = $body['lat'] ?? $event['lat'];
        $lon = $body['lon'] ?? $event['lon'];
        $starts_at = trim($body['starts_at'] ?? $event['starts_at']);

        $date = DateTime::createFromFormat('Y-m-d H:i', $starts_at); // Tenta criar data a partir do que o usuário enviou

        $errors = [];

        if ($name === '') {
            $errors['name'] = "Nome é obrigatório!";
        }

        if ($city === '') {
            $errors['city'] = "Cidade é obrigatório!";
        }

        if (!is_numeric($lat) || $lat === '' || $lat > 90 || $lat < -90 ) {
            $errors['latitude'] = "Valor faltando ou inválido para latitude";
        }

        if (!is_numeric($lon) || $lon === '' || $lon > 180 || $lon < -180) {
            $errors['longitude'] = "Valor faltando ou inválido para longitude";
        }

        if (!$date) {
            $errors['date'] = "Data mal formatada ou inválida";
        }

        if ($errors !== []) {
            Response::json(['errors' => $errors], 422);
            return;
        }

        $rowsChanged = $this->eventRepository->update($eventId, $userId, $name, $city, $lat, $lon, $starts_at);
        Response::json([
            'message' => "Evento atualizado com sucesso",
            'eventId' => $eventId
        ], 200);
    }

    public function destroy(int $eventId) :void
    {
        $userId = Auth::requireUser();
        $deleted = $this->eventRepository->delete($eventId, $userId);
        if (!$deleted) {
            Response::json([
                'error' => "Evento não existe"
            ], 404);
            return;
        }
        Response::json([
            'message' => "Evento deletado"
        ], 200);
    }

    public function weather(int $eventId) :void
    {
        $userId = Auth::requireUser();
        $event = $this->eventRepository->findByIdForUser($eventId, $userId);

        if (!$event) {
            Response::json(['error' => "Evento não existe"], 404);
            return;
        }

        Response::json($this->weatherService->forEvent($event), 200);
    }
}
