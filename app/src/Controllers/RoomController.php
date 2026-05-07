<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;

final class RoomController extends Controller
{
    public function __construct(
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->render('rooms/index', [
            'title' => 'Raeume',
            'object' => $object,
            'rooms' => $this->rooms->allForObject((int) $object['id']),
        ]);
    }

    public function createForm(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->render('rooms/form', [
            'title' => 'Raum anlegen',
            'object' => $object,
            'room' => null,
            'action' => '/rooms',
            'submitLabel' => 'Raum speichern',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $objectId = $this->positiveInt($_POST['object_id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $data = $this->roomData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Raumnamen eintragen.');
            $this->redirect('/rooms/new?object_id=' . $objectId);
            return;
        }

        $this->rooms->create($objectId, $data);
        Session::flash('success', 'Raum wurde angelegt.');
        $this->redirect('/rooms?object_id=' . $objectId);
    }

    public function editForm(): void
    {
        $user = Auth::requireLogin();
        $room = $this->roomFromQuery($user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $this->render('rooms/form', [
            'title' => 'Raum bearbeiten',
            'object' => ['id' => $room['object_id'], 'name' => $room['object_name']],
            'room' => $room,
            'action' => '/rooms/update',
            'submitLabel' => 'Aenderungen speichern',
        ]);
    }

    public function update(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $roomId = $this->positiveInt($_POST['id'] ?? null);
        $room = $this->rooms->findForUser($roomId, $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $data = $this->roomData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Raumnamen eintragen.');
            $this->redirect('/rooms/edit?id=' . $roomId);
            return;
        }

        $this->rooms->update($roomId, $data);
        Session::flash('success', 'Raum wurde aktualisiert.');
        $this->redirect('/rooms?object_id=' . (int) $room['object_id']);
    }

    public function delete(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $roomId = $this->positiveInt($_POST['id'] ?? null);
        $room = $this->rooms->findForUser($roomId, $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $this->rooms->deactivate($roomId);
        Session::flash('success', 'Raum wurde archiviert.');
        $this->redirect('/rooms?object_id=' . (int) $room['object_id']);
    }

    private function objectFromQuery(array $user): ?array
    {
        return $this->objects->findForUser($this->positiveInt($_GET['object_id'] ?? null), $user);
    }

    private function roomFromQuery(array $user): ?array
    {
        return $this->rooms->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function roomData(): array
    {
        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => $this->optionalString($_POST['description'] ?? null),
            'sort_order' => $this->intOrZero($_POST['sort_order'] ?? null),
        ];
    }

    private function optionalString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }

    private function intOrZero(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? 0 : (int) $int;
    }
}
