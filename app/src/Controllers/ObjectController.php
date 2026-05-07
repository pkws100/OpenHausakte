<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;

final class ObjectController extends Controller
{
    public function __construct(
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();

        $this->render('objects/index', [
            'title' => 'Objekte',
            'objects' => $this->objects->allForUser($user),
        ]);
    }

    public function show(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->render('objects/show', [
            'title' => $object['name'],
            'object' => $object,
            'rooms' => $this->rooms->allForObject((int) $object['id']),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireLogin();

        $this->render('objects/form', [
            'title' => 'Objekt anlegen',
            'object' => null,
            'action' => '/objects',
            'submitLabel' => 'Objekt speichern',
        ]);
    }

    public function create(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $data = $this->objectData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Objektnamen eintragen.');
            $this->redirect('/objects/new');
            return;
        }

        $objectId = $this->objects->create($data, (int) $user['id']);
        Session::flash('success', 'Objekt wurde angelegt.');
        $this->redirect('/objects/show?id=' . $objectId);
    }

    public function editForm(): void
    {
        $user = Auth::requireLogin();
        $object = $this->objectFromQuery($user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->render('objects/form', [
            'title' => 'Objekt bearbeiten',
            'object' => $object,
            'action' => '/objects/update',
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

        $objectId = $this->positiveInt($_POST['id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $data = $this->objectData();

        if ($data['name'] === '') {
            Session::flash('danger', 'Bitte einen Objektnamen eintragen.');
            $this->redirect('/objects/edit?id=' . $objectId);
            return;
        }

        $this->objects->update($objectId, $data);
        Session::flash('success', 'Objekt wurde aktualisiert.');
        $this->redirect('/objects/show?id=' . $objectId);
    }

    public function delete(): void
    {
        $user = Auth::requireLogin();

        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return;
        }

        $objectId = $this->positiveInt($_POST['id'] ?? null);
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null) {
            $this->notFound();
            return;
        }

        $this->objects->deactivate($objectId);
        Session::flash('success', 'Objekt wurde archiviert.');
        $this->redirect('/objects');
    }

    private function objectFromQuery(array $user): ?array
    {
        return $this->objects->findForUser($this->positiveInt($_GET['id'] ?? null), $user);
    }

    private function objectData(): array
    {
        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'address_line1' => $this->optionalString($_POST['address_line1'] ?? null),
            'address_line2' => $this->optionalString($_POST['address_line2'] ?? null),
            'postal_code' => $this->optionalString($_POST['postal_code'] ?? null),
            'city' => $this->optionalString($_POST['city'] ?? null),
            'country' => $this->optionalString($_POST['country'] ?? null),
            'description' => $this->optionalString($_POST['description'] ?? null),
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
}
