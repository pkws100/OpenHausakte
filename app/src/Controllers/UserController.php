<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\Csrf;
use OpenHausakte\Core\Session;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\UserRepository;

final class UserController extends Controller
{
    public const GLOBAL_ROLE_LABELS = [
        'admin' => 'Admin',
        'manager' => 'Manager',
        'editor' => 'Editor',
        'readonly' => 'Nur Lesen',
    ];

    public const OBJECT_ROLE_LABELS = [
        'manager' => 'Manager',
        'editor' => 'Editor',
        'readonly' => 'Nur Lesen',
    ];

    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly ObjectRepository $objects = new ObjectRepository()
    ) {
    }

    public function index(): void
    {
        if (!$this->ensureAdmin()) {
            return;
        }

        $this->render('users/index', [
            'title' => 'Benutzer',
            'users' => $this->users->all(),
            'roleLabels' => self::GLOBAL_ROLE_LABELS,
        ]);
    }

    public function createForm(): void
    {
        if (!$this->ensureAdmin()) {
            return;
        }

        $this->renderForm('Benutzer anlegen', null, '/users/create', 'Benutzer speichern');
    }

    public function create(): void
    {
        if (!$this->ensureAdmin() || !$this->validateCsrf()) {
            return;
        }

        $data = $this->userData();
        $error = $this->validateUserData($data, null, true);

        if ($error !== null) {
            Session::flash('danger', $error);
            $this->redirect('/users/create');
            return;
        }

        $userId = $this->users->create($data, $this->permissionData());
        Session::flash('success', 'Benutzer wurde angelegt. Beim ersten Login muss das Passwort geaendert werden.');
        $this->redirect('/users/edit?id=' . $userId);
    }

    public function editForm(): void
    {
        if (!$this->ensureAdmin()) {
            return;
        }

        $user = $this->userFromQuery();

        if ($user === null) {
            $this->notFound();
            return;
        }

        $this->renderForm('Benutzer bearbeiten', $user, '/users/edit', 'Aenderungen speichern');
    }

    public function update(): void
    {
        if (!$this->ensureAdmin() || !$this->validateCsrf()) {
            return;
        }

        $userId = $this->positiveInt($_POST['id'] ?? null);
        $user = $this->users->find($userId);

        if ($user === null) {
            $this->notFound();
            return;
        }

        $data = $this->userData();
        $error = $this->validateUserData($data, $userId, false);

        if ($error !== null) {
            Session::flash('danger', $error);
            $this->redirect('/users/edit?id=' . $userId);
            return;
        }

        if ($this->wouldDemoteLastAdmin($user, (string) $data['role'])) {
            Session::flash('danger', 'Der letzte aktive Admin darf nicht herabgestuft werden.');
            $this->redirect('/users/edit?id=' . $userId);
            return;
        }

        if (!$this->users->update($userId, $data, $this->permissionData())) {
            Session::flash('danger', 'Der letzte aktive Admin darf nicht herabgestuft werden.');
            $this->redirect('/users/edit?id=' . $userId);
            return;
        }

        Session::flash('success', 'Benutzer wurde aktualisiert.');
        $this->redirect('/users/edit?id=' . $userId);
    }

    public function deactivate(): void
    {
        if (!$this->ensureAdmin() || !$this->validateCsrf()) {
            return;
        }

        $userId = $this->positiveInt($_POST['id'] ?? null);
        $user = $this->users->find($userId);

        if ($user === null) {
            $this->notFound();
            return;
        }

        if (($user['role'] ?? '') === 'admin' && (int) ($user['is_active'] ?? 0) === 1 && $this->users->activeAdminCount() <= 1) {
            Session::flash('danger', 'Der letzte aktive Admin darf nicht deaktiviert werden.');
            $this->redirect('/users');
            return;
        }

        if (!$this->users->deactivate($userId)) {
            Session::flash('danger', 'Der letzte aktive Admin darf nicht deaktiviert werden.');
            $this->redirect('/users');
            return;
        }

        Session::flash('success', 'Benutzer wurde deaktiviert.');
        $this->redirect('/users');
    }

    public function resetPasswordForm(): void
    {
        if (!$this->ensureAdmin()) {
            return;
        }

        $user = $this->userFromQuery();

        if ($user === null) {
            $this->notFound();
            return;
        }

        $this->render('users/reset_password', [
            'title' => 'Passwort neu setzen',
            'managedUser' => $user,
        ]);
    }

    public function resetPassword(): void
    {
        if (!$this->ensureAdmin() || !$this->validateCsrf()) {
            return;
        }

        $userId = $this->positiveInt($_POST['id'] ?? null);
        $user = $this->users->find($userId);

        if ($user === null) {
            $this->notFound();
            return;
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        if (mb_strlen($password) < 10) {
            Session::flash('danger', 'Das neue Passwort muss mindestens 10 Zeichen lang sein.');
            $this->redirect('/users/reset-password?id=' . $userId);
            return;
        }

        if ($password !== $confirmation) {
            Session::flash('danger', 'Die Passwoerter stimmen nicht ueberein.');
            $this->redirect('/users/reset-password?id=' . $userId);
            return;
        }

        $this->users->resetPassword($userId, $password);
        Session::flash('success', 'Passwort wurde neu gesetzt. Der Benutzer muss es beim naechsten Login aendern.');
        $this->redirect('/users/edit?id=' . $userId);
    }

    private function renderForm(string $title, ?array $managedUser, string $action, string $submitLabel): void
    {
        $this->render('users/form', [
            'title' => $title,
            'managedUser' => $managedUser,
            'action' => $action,
            'submitLabel' => $submitLabel,
            'globalRoleLabels' => self::GLOBAL_ROLE_LABELS,
            'objectRoleLabels' => self::OBJECT_ROLE_LABELS,
            'objects' => $this->objects->allActiveForAdmin(),
            'objectPermissions' => $managedUser === null ? [] : $this->users->objectPermissions((int) $managedUser['id']),
        ]);
    }

    private function ensureAdmin(): bool
    {
        $user = Auth::requireLogin();

        if (!Authorization::isAdmin($user)) {
            $this->forbidden();
            return false;
        }

        return true;
    }

    private function validateCsrf(): bool
    {
        if (!Csrf::validate($_POST['_csrf_token'] ?? null)) {
            $this->forbidden();
            return false;
        }

        return true;
    }

    private function userFromQuery(): ?array
    {
        return $this->users->find($this->positiveInt($_GET['id'] ?? null));
    }

    private function userData(): array
    {
        return [
            'display_name' => trim((string) ($_POST['display_name'] ?? '')),
            'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
            'role' => (string) ($_POST['role'] ?? 'readonly'),
            'password' => (string) ($_POST['password'] ?? ''),
        ];
    }

    private function validateUserData(array $data, ?int $userId, bool $needsPassword): ?string
    {
        if ($data['display_name'] === '') {
            return 'Bitte einen Anzeigenamen eintragen.';
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Bitte eine gueltige E-Mail-Adresse eintragen.';
        }

        if ($this->users->emailExists((string) $data['email'], $userId)) {
            return 'Diese E-Mail-Adresse wird bereits verwendet.';
        }

        if (!Authorization::isValidGlobalRole((string) $data['role'])) {
            return 'Ungueltige globale Rolle.';
        }

        if ($needsPassword) {
            if (mb_strlen((string) $data['password']) < 10) {
                return 'Das Passwort muss mindestens 10 Zeichen lang sein.';
            }

            if ($data['password'] !== (string) ($_POST['password_confirmation'] ?? '')) {
                return 'Die Passwoerter stimmen nicht ueberein.';
            }
        }

        return null;
    }

    private function permissionData(): array
    {
        $rawPermissions = $_POST['object_permissions'] ?? [];

        if (!is_array($rawPermissions)) {
            return [];
        }

        $permissions = [];

        foreach ($rawPermissions as $objectId => $role) {
            $objectId = filter_var($objectId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $role = (string) $role;

            if ($objectId !== false && Authorization::isValidObjectRole($role)) {
                $permissions[(int) $objectId] = $role;
            }
        }

        return $permissions;
    }

    private function wouldDemoteLastAdmin(array $user, string $newRole): bool
    {
        return ($user['role'] ?? '') === 'admin'
            && (int) ($user['is_active'] ?? 0) === 1
            && $newRole !== 'admin'
            && $this->users->activeAdminCount() <= 1;
    }

    private function positiveInt(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? 0 : (int) $int;
    }
}
