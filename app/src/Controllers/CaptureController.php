<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Authorization;
use OpenHausakte\Core\Controller;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\ObjectRepository;
use OpenHausakte\Repositories\RoomRepository;

final class CaptureController extends Controller
{
    public function __construct(
        private readonly ObjectRepository $objects = new ObjectRepository(),
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly AssetRepository $assets = new AssetRepository()
    ) {
    }

    public function index(): void
    {
        $user = Auth::requireLogin();
        $type = $this->captureType($_GET['type'] ?? null);

        if ($type === null) {
            if (array_key_exists('type', $_GET)) {
                $this->notFound();
                return;
            }

            $this->renderStart($user);
            return;
        }

        if ($type === 'object') {
            if (!Authorization::canCreateObject($user)) {
                $this->forbidden();
                return;
            }

            $this->redirect('/objects/new');
            return;
        }

        if ($type === 'document') {
            $target = $this->documentTarget($_GET['target'] ?? null);

            if ($target === null) {
                if (array_key_exists('target', $_GET)) {
                    $this->notFound();
                    return;
                }

                $this->renderDocumentTarget($user);
                return;
            }

            $this->handleContextSelection($user, $type, $target);
            return;
        }

        $this->handleContextSelection($user, $type, null);
    }

    private function handleContextSelection(array $user, string $type, ?string $target): void
    {
        $objectId = $this->positiveIntFromQuery('object_id');

        if ($objectId < 0) {
            $this->notFound();
            return;
        }

        if ($objectId === 0) {
            $this->renderObjectSelection($user, $type, $target);
            return;
        }

        $object = $this->writableObject($objectId, $user);
        if ($object === null) {
            $this->notFound();
            return;
        }

        if ($type === 'room') {
            $this->redirect('/rooms/new?object_id=' . $objectId);
            return;
        }

        $roomId = $this->positiveIntFromQuery('room_id');
        if ($roomId < 0) {
            $this->notFound();
            return;
        }

        if ($roomId === 0) {
            $this->renderRoomSelection($object, $type, $target);
            return;
        }

        $room = $this->writableRoom($roomId, $objectId, $user);
        if ($room === null) {
            $this->notFound();
            return;
        }

        if ($type === 'asset') {
            $this->redirect('/assets/new?room_id=' . $roomId);
            return;
        }

        if ($target === 'room') {
            $this->redirect('/documents/new?room_id=' . $roomId);
            return;
        }

        $assetId = $this->positiveIntFromQuery('asset_id');
        if ($assetId < 0) {
            $this->notFound();
            return;
        }

        if ($assetId === 0) {
            $this->renderAssetSelection($object, $room);
            return;
        }

        $asset = $this->writableAsset($assetId, $roomId, $user);
        if ($asset === null) {
            $this->notFound();
            return;
        }

        $this->redirect('/documents/new?asset_id=' . $assetId);
    }

    private function renderStart(array $user): void
    {
        $cards = [];
        $writableObjects = $this->writableObjects($user);

        if (Authorization::canCreateObject($user)) {
            $cards[] = [
                'eyebrow' => 'Neu',
                'title' => 'Objekt',
                'description' => 'Ein neues Haus, eine Wohnung oder ein anderes Objekt erfassen.',
                'url' => '/capture?type=object',
                'action' => 'Objekt anlegen',
                'buttonClass' => 'secondary-button',
            ];
        }

        if ($writableObjects !== []) {
            $cards[] = [
                'eyebrow' => 'Objekt waehlen',
                'title' => 'Raum',
                'description' => 'Erst das Objekt waehlen und danach einen neuen Raum anlegen.',
                'url' => '/capture?type=room',
                'action' => 'Raum erfassen',
                'buttonClass' => 'secondary-button',
            ];
            $cards[] = [
                'eyebrow' => 'Objekt und Raum waehlen',
                'title' => 'Geraet',
                'description' => 'Ein Geraet einem vorhandenen Raum zuordnen.',
                'url' => '/capture?type=asset',
                'action' => 'Geraet erfassen',
                'buttonClass' => 'primary-button',
            ];
            $cards[] = [
                'eyebrow' => 'Raum oder Geraet',
                'title' => 'Dokument / Beleg',
                'description' => 'Zum normalen Dokumentupload oder zur Scan-Erfassung wechseln.',
                'url' => '/capture?type=document',
                'action' => 'Dokument erfassen',
                'buttonClass' => 'secondary-button',
            ];
        }

        $emptyState = null;
        if ($cards === []) {
            $emptyState = Authorization::canCreateObject($user)
                ? [
                    'title' => 'Noch kein beschreibbares Objekt',
                    'message' => 'Legen Sie zuerst ein Objekt an. Danach fuehrt der Assistent auch zu Raeumen, Geraeten und Dokumenten.',
                    'actionUrl' => '/objects/new',
                    'actionLabel' => 'Objekt anlegen',
                ]
                : [
                    'title' => 'Keine Erfassung moeglich',
                    'message' => 'Sie haben aktuell kein Objekt mit Schreibrecht. Bitte lassen Sie die Berechtigungen durch einen Admin pruefen.',
                ];
        }

        $this->render('capture/index', [
            'title' => 'Erfassungsassistent',
            'heading' => 'Was wollen Sie erfassen?',
            'lead' => 'Der Assistent fragt nur den passenden Kontext ab und leitet danach in die bestehenden Formulare weiter.',
            'breadcrumb' => [
                ['label' => 'Dashboard', 'url' => '/dashboard'],
                ['label' => 'Assistent'],
            ],
            'cards' => $cards,
            'emptyState' => $emptyState,
            'backUrl' => '/dashboard',
            'backLabel' => 'Zum Dashboard',
        ]);
    }

    private function renderDocumentTarget(array $user): void
    {
        if ($this->writableObjects($user) === []) {
            $this->render('capture/index', [
                'title' => 'Dokument erfassen',
                'heading' => 'Dokument erfassen',
                'lead' => 'Dokumente koennen nur in Objekten mit Schreibrecht erfasst werden.',
                'breadcrumb' => [
                    ['label' => 'Dashboard', 'url' => '/dashboard'],
                    ['label' => 'Assistent', 'url' => '/capture'],
                    ['label' => 'Dokument'],
                ],
                'cards' => [],
                'emptyState' => Authorization::canCreateObject($user)
                    ? [
                        'title' => 'Noch kein beschreibbares Objekt',
                        'message' => 'Legen Sie zuerst ein Objekt an. Danach koennen Raum- und Geraetedokumente erfasst werden.',
                        'actionUrl' => '/objects/new',
                        'actionLabel' => 'Objekt anlegen',
                    ]
                    : [
                        'title' => 'Keine Dokumenterfassung moeglich',
                        'message' => 'Sie haben aktuell kein Objekt mit Schreibrecht. Bitte lassen Sie die Berechtigungen durch einen Admin pruefen.',
                    ],
                'backUrl' => '/capture',
                'backLabel' => 'Zurueck',
            ]);
            return;
        }

        $this->render('capture/index', [
            'title' => 'Dokument erfassen',
            'heading' => 'Wofuer ist das Dokument?',
            'lead' => 'Dokumente werden aktuell einem Raum oder einem Geraet zugeordnet.',
            'breadcrumb' => [
                ['label' => 'Dashboard', 'url' => '/dashboard'],
                ['label' => 'Assistent', 'url' => '/capture'],
                ['label' => 'Dokument'],
            ],
            'cards' => [
                [
                    'eyebrow' => 'Kaufbeleg, Anleitung, Foto',
                    'title' => 'Geraetedokument',
                    'description' => 'Erst Objekt, Raum und Geraet waehlen. Danach oeffnet sich der bekannte Dokumentupload.',
                    'url' => '/capture?type=document&target=asset',
                    'action' => 'Geraet waehlen',
                    'buttonClass' => 'primary-button',
                ],
                [
                    'eyebrow' => 'Raumbezug',
                    'title' => 'Raumdokument',
                    'description' => 'Erst Objekt und Raum waehlen. Danach oeffnet sich der Dokumentupload fuer den Raum.',
                    'url' => '/capture?type=document&target=room',
                    'action' => 'Raum waehlen',
                    'buttonClass' => 'secondary-button',
                ],
            ],
            'emptyState' => null,
            'backUrl' => '/capture',
            'backLabel' => 'Zurueck',
        ]);
    }

    private function renderObjectSelection(array $user, string $type, ?string $target): void
    {
        $objects = $this->writableObjects($user);
        $cards = [];

        foreach ($objects as $object) {
            $cards[] = [
                'eyebrow' => $this->objectAddress($object),
                'title' => (string) $object['name'],
                'description' => ((int) ($object['room_count'] ?? 0)) === 1
                    ? '1 aktiver Raum'
                    : (int) ($object['room_count'] ?? 0) . ' aktive Raeume',
                'url' => $this->captureUrl(array_filter([
                    'type' => $type,
                    'target' => $target,
                    'object_id' => (int) $object['id'],
                ], static fn ($value): bool => $value !== null && $value !== '')),
                'action' => 'Objekt auswaehlen',
                'buttonClass' => 'secondary-button',
            ];
        }

        $emptyState = null;
        if ($cards === []) {
            $emptyState = Authorization::canCreateObject($user)
                ? [
                    'title' => 'Kein beschreibbares Objekt vorhanden',
                    'message' => 'Legen Sie zuerst ein Objekt an, um danach Raeume, Geraete oder Dokumente zu erfassen.',
                    'actionUrl' => '/objects/new',
                    'actionLabel' => 'Objekt anlegen',
                ]
                : [
                    'title' => 'Keine Objekte mit Schreibrecht',
                    'message' => 'Dieser Assistent zeigt nur Objekte, in denen Sie Daten erfassen duerfen.',
                ];
        }

        $this->render('capture/index', [
            'title' => 'Objekt waehlen',
            'heading' => $this->objectStepHeading($type, $target),
            'lead' => 'Es werden nur aktive Objekte mit Schreibrecht angezeigt.',
            'breadcrumb' => $this->breadcrumbFor($type, $target, null, null),
            'cards' => $cards,
            'emptyState' => $emptyState,
            'backUrl' => $type === 'document' ? '/capture?type=document' : '/capture',
            'backLabel' => 'Zurueck',
        ]);
    }

    private function renderRoomSelection(array $object, string $type, ?string $target): void
    {
        $rooms = $this->rooms->allForObject((int) $object['id']);
        $cards = [];

        foreach ($rooms as $room) {
            $cards[] = [
                'eyebrow' => 'Sortierung ' . (int) ($room['sort_order'] ?? 0),
                'title' => (string) $room['name'],
                'description' => ((int) ($room['asset_count'] ?? 0)) === 1
                    ? '1 aktives Geraet'
                    : (int) ($room['asset_count'] ?? 0) . ' aktive Geraete',
                'url' => $this->captureUrl(array_filter([
                    'type' => $type,
                    'target' => $target,
                    'object_id' => (int) $object['id'],
                    'room_id' => (int) $room['id'],
                ], static fn ($value): bool => $value !== null && $value !== '')),
                'action' => $this->roomActionLabel($type, $target),
                'buttonClass' => 'secondary-button',
            ];
        }

        $this->render('capture/index', [
            'title' => 'Raum waehlen',
            'heading' => $this->roomStepHeading($type, $target),
            'lead' => 'Objekt: ' . (string) $object['name'],
            'breadcrumb' => $this->breadcrumbFor($type, $target, $object, null),
            'cards' => $cards,
            'emptyState' => $cards === [] ? [
                'title' => 'Noch keine aktiven Raeume',
                'message' => 'Legen Sie zuerst einen Raum in diesem Objekt an.',
                'actionUrl' => '/rooms/new?object_id=' . (int) $object['id'],
                'actionLabel' => 'Raum anlegen',
            ] : null,
            'backUrl' => $this->captureUrl(array_filter([
                'type' => $type,
                'target' => $target,
            ], static fn ($value): bool => $value !== null && $value !== '')),
            'backLabel' => 'Zurueck',
        ]);
    }

    private function renderAssetSelection(array $object, array $room): void
    {
        $assets = $this->assets->allForRoomWithNextMaintenance((int) $room['id']);
        $cards = [];

        foreach ($assets as $asset) {
            $manufacturerLine = trim(implode(' / ', array_filter([
                $asset['manufacturer'] ?? null,
                $asset['model'] ?? null,
            ])));

            $cards[] = [
                'eyebrow' => (string) ($asset['category_name'] ?? 'Geraet'),
                'title' => (string) $asset['name'],
                'description' => $manufacturerLine !== '' ? $manufacturerLine : 'Keine Herstellerdaten hinterlegt',
                'meta' => (string) ($asset['status'] ?? 'active') === 'active' ? 'Aktiv' : (string) ($asset['status'] ?? ''),
                'url' => '/capture?type=document&target=asset&object_id=' . (int) $object['id']
                    . '&room_id=' . (int) $room['id']
                    . '&asset_id=' . (int) $asset['id'],
                'action' => 'Dokument erfassen',
                'buttonClass' => 'secondary-button',
            ];
        }

        $this->render('capture/index', [
            'title' => 'Geraet waehlen',
            'heading' => 'Geraet fuer Dokument waehlen',
            'lead' => (string) $object['name'] . ' / ' . (string) $room['name'],
            'breadcrumb' => $this->breadcrumbFor('document', 'asset', $object, $room),
            'cards' => $cards,
            'emptyState' => $cards === [] ? [
                'title' => 'Noch keine aktiven Geraete',
                'message' => 'Legen Sie zuerst ein Geraet in diesem Raum an.',
                'actionUrl' => '/assets/new?room_id=' . (int) $room['id'],
                'actionLabel' => 'Geraet anlegen',
            ] : null,
            'backUrl' => '/capture?type=document&target=asset&object_id=' . (int) $object['id'],
            'backLabel' => 'Zurueck',
        ]);
    }

    private function writableObjects(array $user): array
    {
        return array_values(array_filter(
            $this->objects->allForUser($user, 'name'),
            static fn (array $object): bool => Authorization::canWriteObject($object, $user)
        ));
    }

    private function writableObject(int $objectId, array $user): ?array
    {
        $object = $this->objects->findForUser($objectId, $user);

        if ($object === null || !Authorization::canWriteObject($object, $user)) {
            return null;
        }

        return $object;
    }

    private function writableRoom(int $roomId, int $objectId, array $user): ?array
    {
        $room = $this->rooms->findForUser($roomId, $user);

        if (
            $room === null
            || (int) $room['object_id'] !== $objectId
            || !Authorization::canWriteObject($room, $user)
        ) {
            return null;
        }

        return $room;
    }

    private function writableAsset(int $assetId, int $roomId, array $user): ?array
    {
        $asset = $this->assets->findForUser($assetId, $user);

        if (
            $asset === null
            || (int) $asset['room_id'] !== $roomId
            || !Authorization::canWriteObject($asset, $user)
        ) {
            return null;
        }

        return $asset;
    }

    private function captureType(mixed $value): ?string
    {
        $type = is_string($value) ? $value : '';

        return in_array($type, ['object', 'room', 'asset', 'document'], true) ? $type : null;
    }

    private function documentTarget(mixed $value): ?string
    {
        $target = is_string($value) ? $value : '';

        return in_array($target, ['asset', 'room'], true) ? $target : null;
    }

    private function positiveIntFromQuery(string $key): int
    {
        if (!array_key_exists($key, $_GET) || $_GET[$key] === '') {
            return 0;
        }

        $value = $_GET[$key];

        if (!is_scalar($value)) {
            return -1;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? -1 : (int) $integer;
    }

    /**
     * @param array<string, int|string> $params
     */
    private function captureUrl(array $params): string
    {
        return '/capture?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    private function objectAddress(array $object): string
    {
        $parts = array_filter([
            $object['address_line1'] ?? null,
            trim(implode(' ', array_filter([$object['postal_code'] ?? null, $object['city'] ?? null]))),
        ]);

        return $parts === [] ? 'Objekt' : implode(', ', $parts);
    }

    private function objectStepHeading(string $type, ?string $target): string
    {
        if ($type === 'room') {
            return 'Objekt fuer neuen Raum waehlen';
        }

        if ($type === 'asset') {
            return 'Objekt fuer neues Geraet waehlen';
        }

        return $target === 'room'
            ? 'Objekt fuer Raumdokument waehlen'
            : 'Objekt fuer Geraetedokument waehlen';
    }

    private function roomStepHeading(string $type, ?string $target): string
    {
        if ($type === 'asset') {
            return 'Raum fuer neues Geraet waehlen';
        }

        return $target === 'room'
            ? 'Raum fuer Dokument waehlen'
            : 'Raum fuer Geraetedokument waehlen';
    }

    private function roomActionLabel(string $type, ?string $target): string
    {
        if ($type === 'asset') {
            return 'Geraet anlegen';
        }

        return $target === 'room' ? 'Dokument erfassen' : 'Raum auswaehlen';
    }

    private function breadcrumbFor(string $type, ?string $target, ?array $object, ?array $room): array
    {
        $breadcrumb = [
            ['label' => 'Assistent', 'url' => '/capture'],
        ];

        $typeLabel = match ($type) {
            'room' => 'Raum',
            'asset' => 'Geraet',
            'document' => 'Dokument',
            default => 'Erfassung',
        };

        if ($type === 'document') {
            if ($target !== null) {
                $breadcrumb[] = [
                    'label' => $target === 'room' ? 'Raumdokument' : 'Geraetedokument',
                    'url' => '/capture?type=document&target=' . rawurlencode($target),
                ];
            } else {
                $breadcrumb[] = ['label' => $typeLabel, 'url' => '/capture?type=document'];
            }
        } else {
            $breadcrumb[] = ['label' => $typeLabel, 'url' => '/capture?type=' . rawurlencode($type)];
        }

        if ($object !== null) {
            $breadcrumb[] = [
                'label' => (string) $object['name'],
                'url' => $this->captureUrl(array_filter([
                    'type' => $type,
                    'target' => $target,
                    'object_id' => (int) $object['id'],
                ], static fn ($value): bool => $value !== null && $value !== '')),
            ];
        }

        if ($room !== null) {
            $breadcrumb[] = [
                'label' => (string) $room['name'],
                'url' => $this->captureUrl(array_filter([
                    'type' => $type,
                    'target' => $target,
                    'object_id' => (int) $object['id'],
                    'room_id' => (int) $room['id'],
                ], static fn ($value): bool => $value !== null && $value !== '')),
            ];
        }

        return $breadcrumb;
    }
}
