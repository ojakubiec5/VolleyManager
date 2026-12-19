<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Model\Player;
use App\Domain\Model\Position;
use App\Domain\Service\MatchEngineService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MatchEngineServiceTest extends TestCase
{
    public function testSimulateMatchProducesValidVolleyballScore(): void
    {
        $engine = new MatchEngineService();
        $homeRoster = [
            new Player(1, 1, 'Jan', 'Kowalski', Position::OUTSIDE_HITTER, 85, 80, 82, 84, 20000),
            new Player(2, 1, 'Piotr', 'Nowak', Position::OPPOSITE, 88, 78, 86, 60, 25000),
        ];
        $awayRoster = [
            new Player(3, 2, 'Adam', 'Zieliński', Position::MIDDLE_BLOCKER, 82, 89, 80, 55, 22000),
            new Player(4, 2, 'Marek', 'Wiśniewski', Position::SETTER, 70, 75, 81, 65, 21000),
        ];

        $result = $engine->simulateMatch('Warszawa', $homeRoster, 'Zawiercie', $awayRoster);

        $this->assertTrue($result->getHomeSets() === 3 || $result->getAwaySets() === 3);
        $this->assertLessThanOrEqual(5, $result->getHomeSets() + $result->getAwaySets());
        $this->assertSame(3, $result->getHomeLeaguePoints() + $result->getAwayLeaguePoints());
        $this->assertNotEmpty($result->getEvents());
    }

    public function testSimulateMatchThrowsExceptionWhenRosterIsEmpty(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $engine = new MatchEngineService();
        $engine->simulateMatch('Warszawa', [], 'Zawiercie', []);
    }
        public function testLiberoNeverScoresInMatchEvents(): void
    {
        $engine = new MatchEngineService();
        $homeRoster = [
            new Player(1, 1, 'Bartłomiej', 'Bołądź', Position::OPPOSITE, 88, 80, 85, 55, 35000),
            new Player(2, 1, 'Damian', 'Wojtaszek', Position::LIBERO, 40, 45, 50, 92, 28000),
        ];
        $awayRoster = [
            new Player(3, 2, 'Karol', 'Butryn', Position::OPPOSITE, 89, 79, 88, 52, 36000),
            new Player(4, 2, 'Luke', 'Perry', Position::LIBERO, 42, 44, 52, 90, 27000),
        ];

        $result = $engine->simulateMatch('Warszawa', $homeRoster, 'Zawiercie', $awayRoster);

        foreach ($result->getEvents() as $event) {
            $desc = $event->toArray()['description'];
            $this->assertStringNotContainsString('Wojtaszek', $desc);
            $this->assertStringNotContainsString('Perry', $desc);
        }
    }

}
