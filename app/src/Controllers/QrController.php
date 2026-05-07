<?php

declare(strict_types=1);

namespace OpenHausakte\Controllers;

use OpenHausakte\Core\Auth;
use OpenHausakte\Core\Controller;
use OpenHausakte\Core\QrCodeService;
use OpenHausakte\Repositories\AssetRepository;
use OpenHausakte\Repositories\RoomRepository;

final class QrController extends Controller
{
    public function __construct(
        private readonly RoomRepository $rooms = new RoomRepository(),
        private readonly AssetRepository $assets = new AssetRepository(),
        private readonly QrCodeService $qrCodes = new QrCodeService()
    ) {
    }

    public function roomRedirect(): void
    {
        $user = Auth::requireLogin();
        $room = $this->rooms->findByQrTokenForUser($this->tokenFromQuery(), $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $this->redirect('/assets?room_id=' . (int) $room['id']);
    }

    public function assetRedirect(): void
    {
        $user = Auth::requireLogin();
        $asset = $this->assets->findByQrTokenForUser($this->tokenFromQuery(), $user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        $this->redirect('/assets/show?id=' . (int) $asset['id']);
    }

    public function roomPrint(): void
    {
        $user = Auth::requireLogin();
        $id = $this->positiveInt($_GET['id'] ?? null);
        $room = $this->rooms->findForUser($id, $user);

        if ($room === null) {
            $this->notFound();
            return;
        }

        $relativeLink = '/qr/room?token=' . rawurlencode((string) $room['qr_token']);
        $this->render('qr/print', [
            'title' => 'QR-Code Raum',
            'heading' => 'QR-Code Raum',
            'label' => $room['object_name'] . ' / ' . $room['name'],
            'relativeLink' => $relativeLink,
            'qrSvg' => $this->qrCodes->svg($this->qrCodes->absoluteUrl($relativeLink)),
            'backLink' => '/assets?room_id=' . (int) $room['id'],
        ]);
    }

    public function assetPrint(): void
    {
        $user = Auth::requireLogin();
        $id = $this->positiveInt($_GET['id'] ?? null);
        $asset = $this->assets->findForUser($id, $user);

        if ($asset === null) {
            $this->notFound();
            return;
        }

        $relativeLink = '/qr/asset?token=' . rawurlencode((string) $asset['qr_token']);
        $this->render('qr/print', [
            'title' => 'QR-Code Geraet',
            'heading' => 'QR-Code Geraet',
            'label' => $asset['object_name'] . ' / ' . $asset['room_name'] . ' / ' . $asset['name'],
            'relativeLink' => $relativeLink,
            'qrSvg' => $this->qrCodes->svg($this->qrCodes->absoluteUrl($relativeLink)),
            'backLink' => '/assets/show?id=' . (int) $asset['id'],
        ]);
    }

    private function tokenFromQuery(): string
    {
        $token = trim((string) ($_GET['token'] ?? ''));

        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return '';
        }

        return $token;
    }

    private function positiveInt(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? 0 : (int) $id;
    }
}
