<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Service\MatchEngineService;
use App\Repositories\PostgresMatchRepository;
use App\Repositories\PostgresPlayerRepository;
use App\Routing\Request;
use App\Routing\Response;
use App\View\ViewRenderer;
use InvalidArgumentException;

class MatchController
{
    public function __construct(
        private readonly PostgresMatchRepository $matchRepository,
        private readonly PostgresPlayerRepository $playerRepository,
        private readonly MatchEngineService $engine,
        private readonly ViewRenderer $view
    ) {}

    public function index(Request $request): Response
    {
        $matches = $this->matchRepository->findAllWithClubNames();
        $html = $this->view->render('matches/index', [
            'title' => 'Terminarz i Symulacja - VolleyManager',
            'matches' => $matches,
        ]);

        return Response::html($html);
    }

    public function showApi(Request $request, array $params): Response
    {
        $matchId = (int) $params['id'];
        $match = $this->matchRepository->findByIdWithClubNames($matchId);

        if ($match === null) {
            return Response::json(['error' => 'Mecz nie istnieje.'], 404);
        }

        $events = $this->matchRepository->findEventsByMatchId($matchId);

        return Response::json([
            'match' => $match,
            'events' => $events,
        ]);
    }

    public function simulateApi(Request $request, array $params): Response
    {
        $matchId = (int) $params['id'];
        $match = $this->matchRepository->findByIdWithClubNames($matchId);

        if ($match === null) {
            return Response::json(['error' => 'Mecz nie istnieje.'], 404);
        }

        if ((bool) $match['is_played']) {
            return Response::json(['error' => 'Ten mecz został już rozegrany.'], 409);
        }

        $homeRoster = $this->playerRepository->findByClubId((int) $match['home_club_id']);
        $awayRoster = $this->playerRepository->findByClubId((int) $match['away_club_id']);

        try {
            $result = $this->engine->simulateMatch(
                (string) $match['home_club_name'],
                $homeRoster,
                (string) $match['away_club_name'],
                $awayRoster
            );

            $this->matchRepository->saveMatchSimulationResult(
                $matchId,
                (int) $match['home_club_id'],
                (int) $match['away_club_id'],
                $result
            );

            return Response::json([
                'match_id' => $matchId,
                'home_club' => $match['home_club_name'],
                'away_club' => $match['away_club_name'],
                'home_sets' => $result->getHomeSets(),
                'away_sets' => $result->getAwaySets(),
                'events' => array_map(static fn($e) => $e->toArray(), $result->getEvents()),
            ]);
        } catch (InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }
}
