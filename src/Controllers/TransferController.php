<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\PostgresMessageRepository;
use App\Repositories\PostgresTransferRepository;
use App\Routing\Request;
use App\Routing\Response;
use App\Security\CsrfGuard;
use App\Security\SessionManager;
use App\View\ViewRenderer;

class TransferController
{
    public function __construct(
        private readonly PostgresTransferRepository $transferRepository,
        private readonly PostgresMessageRepository $messageRepository,
        private readonly ViewRenderer $view
    ) {}

    public function index(Request $request): Response
    {
        $user = SessionManager::getUser();
        if ($user === null) {
            return Response::redirect('/login');
        }

        $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
        $myClubId = isset($_SESSION['active_club_id']) ? (int) $_SESSION['active_club_id'] : 0;
        if ($careerId <= 0 || $myClubId <= 0) {
            return Response::redirect('/careers');
        }

        $position = isset($_GET['pos']) ? trim((string) $_GET['pos']) : 'ALL';
        $rawPlayers = $this->transferRepository->findAvailablePlayers($careerId, $myClubId, $position);
        $myClubState = $this->transferRepository->getClubState($careerId, $myClubId) ?? ['budget' => 0, 'reputation' => 3];

        $players = [];
        foreach ($rawPlayers as $row) {
            $ovr = $this->calculateOverall($row);
            $row['ovr'] = $ovr;
            $row['market_value'] = $this->calculateMarketValue($ovr);
            $players[] = $row;
        }

        $flashSuccess = $_SESSION['transfer_success'] ?? null;
        $flashError = $_SESSION['transfer_error'] ?? null;
        unset($_SESSION['transfer_success'], $_SESSION['transfer_error']);

        return Response::html($this->view->render('transfers/index', [
            'title' => 'Rynek transferowy - VolleyManager',
            'players' => $players,
            'myClubState' => $myClubState,
            'selectedPosition' => $position,
            'csrfToken' => CsrfGuard::generateToken(),
            'success' => $flashSuccess,
            'error' => $flashError,
        ]));
    }

    public function makeOffer(Request $request): Response
    {
        $user = SessionManager::getUser();
        if ($user === null) {
            return Response::redirect('/login');
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
        $myClubId = isset($_SESSION['active_club_id']) ? (int) $_SESSION['active_club_id'] : 0;
        if ($careerId <= 0 || $myClubId <= 0) {
            return Response::redirect('/careers');
        }

        $playerId = (int) $request->getBodyParam('player_id', 0);
        $fee = max(0, (int) $request->getBodyParam('offer_fee', 0));

        $player = $this->transferRepository->findPlayerInCareer($careerId, $playerId);
        if ($player === null || (int) $player['club_id'] === $myClubId) {
            $_SESSION['transfer_error'] = 'Nie znaleziono zawodnika na rynku transferowym.';
            return Response::redirect('/transfers');
        }

        $myClubState = $this->transferRepository->getClubState($careerId, $myClubId);
        if ($myClubState === null || $fee > $myClubState['budget']) {
            $_SESSION['transfer_error'] = 'Twój klub nie ma wystarczającego budżetu na taką ofertę.';
            return Response::redirect('/transfers');
        }

        $ovr = $this->calculateOverall($player);
        $marketValue = $this->calculateMarketValue($ovr);
        $minAcceptable = (int) round($marketValue * 0.95);
        $fullName = $player['first_name'] . ' ' . $player['last_name'];

        if ($fee < $minAcceptable) {
            $this->messageRepository->create(
                $careerId,
                'TRANSFER_REJECTED',
                sprintf('Odrzucona oferta: %s', $fullName),
                sprintf(
                    "Klub %s odrzucił Twoją ofertę %s PLN za %s.\nOczekiwana kwota odstępnego to co najmniej %s PLN.",
                    (string) $player['club_name'],
                    number_format($fee, 0, ',', ' '),
                    $fullName,
                    number_format($minAcceptable, 0, ',', ' ')
                )
            );

            $_SESSION['transfer_error'] = sprintf(
                'Oferta %s PLN za %s została wysłana — odpowiedź znajdziesz w Skrzynce odbiorczej.',
                number_format($fee, 0, ',', ' '),
                $fullName
            );
            return Response::redirect('/transfers');
        }

        $this->messageRepository->create(
            $careerId,
            'TRANSFER_NEGOTIATION',
            sprintf('Akceptacja oferty: %s', $fullName),
            sprintf(
                "Klub %s zaakceptował Twoją ofertę w wysokości %s PLN za zawodnika %s (%s, OVR %d).\n\nPrzejdź poniżej do negocjacji kontraktu indywidualnego. Obecna pensja zawodnika: %s PLN.",
                (string) $player['club_name'],
                number_format($fee, 0, ',', ' '),
                $fullName,
                (string) $player['position'],
                $ovr,
                number_format((int) $player['salary'], 0, ',', ' ')
            ),
            [
                'player_id' => (int) $player['id'],
                'player_name' => $fullName,
                'seller_club_id' => (int) $player['club_id'],
                'seller_club_name' => (string) $player['club_name'],
                'transfer_fee' => $fee,
                'current_salary' => (int) $player['salary'],
                'ovr' => $ovr,
            ]
        );

        $_SESSION['transfer_success'] = sprintf(
            'Oferta za %s została wysłana! Sprawdź Skrzynkę odbiorczą, aby poznać odpowiedź klubu.',
            $fullName
        );

        return Response::redirect('/transfers');
    }

    public function negotiateContract(Request $request): Response
    {
        $user = SessionManager::getUser();
        if ($user === null) {
            return Response::redirect('/login');
        }

        $token = (string) $request->getBodyParam('csrf_token', '');
        if (!CsrfGuard::validateToken($token)) {
            return Response::html('Nieprawidłowy token CSRF.', 403);
        }

        $careerId = isset($_SESSION['active_career_id']) ? (int) $_SESSION['active_career_id'] : 0;
        $myClubId = isset($_SESSION['active_club_id']) ? (int) $_SESSION['active_club_id'] : 0;
        $messageId = (int) $request->getBodyParam('message_id', 0);
        $offeredSalary = max(0, (int) $request->getBodyParam('offered_salary', 0));
        $promise = (string) $request->getBodyParam('promise', 'none');

        $message = $this->messageRepository->findByIdAndCareer($messageId, $careerId);
        if ($message === null || $message['type'] !== 'TRANSFER_NEGOTIATION' || empty($message['payload_json'])) {
            return Response::redirect('/inbox');
        }

        $payload = is_string($message['payload_json'])
            ? json_decode($message['payload_json'], true)
            : $message['payload_json'];

        $playerId = (int) ($payload['player_id'] ?? 0);
        $sellerClubId = (int) ($payload['seller_club_id'] ?? 0);
        $fee = (int) ($payload['transfer_fee'] ?? 0);
        $currentSalary = (int) ($payload['current_salary'] ?? 0);
        $ovr = (int) ($payload['ovr'] ?? 70);
        $playerName = (string) ($payload['player_name'] ?? 'Zawodnik');

        // Zostawiamy starą wiadomość w historii skrzynki (tylko ją oznaczamy jako przeczytaną)
        $this->messageRepository->markAsRead($messageId, $careerId);

        $myClubState = $this->transferRepository->getClubState($careerId, $myClubId);
        if ($myClubState === null) {
            return Response::redirect('/careers');
        }

        $reputation = $myClubState['reputation'];
        $salaryMultiplier = 1.0;

        if ($reputation <= 2 && $ovr >= 78) {
            $this->messageRepository->create(
                $careerId,
                'TRANSFER_REJECTED',
                'Transfer odrzucony: ' . $playerName,
                sprintf('%s odrzucił ofertę — reputacja Twojego klubu (%d★) jest zbyt niska dla zawodnika o OVR %d.', $playerName, $reputation, $ovr)
            );
            return Response::redirect('/inbox');
        }
        if ($reputation === 3 && $ovr >= 84) {
            $this->messageRepository->create(
                $careerId,
                'TRANSFER_REJECTED',
                'Transfer odrzucony: ' . $playerName,
                sprintf('%s odrzucił ofertę — klub o renomie 3★ nie jest wystarczająco atrakcyjny dla gwiazdy (OVR %d).', $playerName, $ovr)
            );
            return Response::redirect('/inbox');
        }

        if (($reputation === 4 && $ovr > 85) || ($reputation === 3 && $ovr >= 79)) {
            $salaryMultiplier = 1.15;
        }

        if ($promise === 'key_player') {
            $salaryMultiplier -= 0.05;
        } elseif ($promise === 'trophies') {
            $salaryMultiplier -= 0.10;
        }

        $requiredSalary = (int) round($currentSalary * max(0.95, $salaryMultiplier));

                if ($offeredSalary < $requiredSalary) {
            $promiseNote = match ($promise) {
                'key_player' => ' oraz obietnicę roli kluczowego zawodnika',
                'trophies' => ' oraz obietnicę walki o puchary',
                default => '',
            };

            $this->messageRepository->create(
                $careerId,
                'TRANSFER_REJECTED',
                'Negocjacje zerwane: ' . $playerName,
                sprintf(
                    '%s odrzucił ofertę pensji %s PLN. Oczekiwał co najmniej %s PLN (uwzględniając renomę %d★%s).',
                    $playerName,
                    number_format($offeredSalary, 0, ',', ' '),
                    number_format($requiredSalary, 0, ',', ' '),
                    $reputation,
                    $promiseNote
                )
            );
            return Response::redirect('/inbox');
        }


        try {
            $this->transferRepository->executeTransfer(
                $careerId,
                $playerId,
                $myClubId,
                $sellerClubId,
                $fee,
                $offeredSalary
            );

            $this->messageRepository->create(
                $careerId,
                'TRANSFER_DONE',
                'Transfer sfinalizowany: ' . $playerName,
                sprintf(
                    'Witamy w klubie! %s podpisał kontrakt z pensją %s PLN. Kwota transferu: %s PLN.',
                    $playerName,
                    number_format($offeredSalary, 0, ',', ' '),
                    number_format($fee, 0, ',', ' ')
                )
            );
        } catch (\Throwable $e) {
            $this->messageRepository->create(
                $careerId,
                'TRANSFER_REJECTED',
                'Błąd transferu: ' . $playerName,
                'Nie udało się sfinalizować transferu: ' . $e->getMessage()
            );
        }

        return Response::redirect('/inbox');
    }

    /** @param array<string, mixed> $row */
    private function calculateOverall(array $row): int
    {
        return (int) round(((int) $row['attack_stat'] + (int) $row['block_stat'] + (int) $row['serve_stat'] + (int) $row['receive_stat']) / 4);
    }

    private function calculateMarketValue(int $ovr): int
    {
        if ($ovr >= 88) {
            return $ovr * 6500;
        }
        if ($ovr >= 80) {
            return $ovr * 4500;
        }
        if ($ovr >= 72) {
            return $ovr * 2800;
        }
        return $ovr * 1500;
    }
}
