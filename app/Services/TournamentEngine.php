<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class TournamentEngine
{
    public static function generateFixtures(int $tournamentId, string $format): int
    {
        $pdo = Database::connection();
        $tournament = $pdo->prepare(
            'SELECT id, format FROM tournaments WHERE id = :id LIMIT 1'
        );
        $tournament->execute(['id' => $tournamentId]);
        $record = $tournament->fetch();
        if (!$record) {
            throw new InvalidArgumentException('Tournament not found.');
        }

        $format = $format ?: (string) $record['format'];
        if (!in_array($format, ['single_elimination', 'double_elimination', 'round_robin', 'league', 'group_knockout'], true)) {
            throw new InvalidArgumentException('Unsupported tournament format.');
        }

        $participants = $pdo->prepare(
            'SELECT tp.team_id
             FROM tournament_participants tp
             INNER JOIN tournament_registrations tr ON tr.id = tp.registration_id
             WHERE tp.tournament_id = :tournament_id
               AND tp.is_active = 1
               AND tr.status = "approved"
               AND tp.team_id IS NOT NULL
             ORDER BY tp.seed_number IS NULL, tp.seed_number, tp.id'
        );
        $participants->execute(['tournament_id' => $tournamentId]);
        $teamIds = array_values(array_filter(array_column($participants->fetchAll(), 'team_id')));
        if (count($teamIds) < 2) {
            throw new InvalidArgumentException('At least two approved teams are required.');
        }

        $pdo->beginTransaction();
        try {
            $existing = $pdo->prepare(
                'SELECT COUNT(*) FROM matches WHERE tournament_id = :id'
            );
            $existing->execute(['id' => $tournamentId]);
            if ((int) $existing->fetchColumn() > 0) {
                throw new RuntimeException('Fixtures already exist. Cancel them before regenerating.');
            }

            $pairs = self::buildPairs($teamIds, $format);
            $insert = $pdo->prepare(
                'INSERT INTO matches
                 (tournament_id, name, round_name, team_one_id, team_two_id, status)
                 VALUES (:tournament_id, :name, :round_name, :team_one_id, :team_two_id, "scheduled")'
            );
            foreach ($pairs as $index => $pair) {
                $insert->execute([
                    'tournament_id' => $tournamentId,
                    'name' => 'Match ' . ($index + 1),
                    'round_name' => $pair['round'],
                    'team_one_id' => $pair['team_one'],
                    'team_two_id' => $pair['team_two'],
                ]);
            }
            $pdo->commit();
            return count($pairs);
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public static function submitResult(
        int $matchId,
        float $teamOneScore,
        float $teamTwoScore,
        int $submittedBy
    ): void {
        if ($teamOneScore < 0 || $teamTwoScore < 0) {
            throw new InvalidArgumentException('Scores cannot be negative.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $match = $pdo->prepare(
                'SELECT id, tournament_id, team_one_id, team_two_id, status
                 FROM matches WHERE id = :id FOR UPDATE'
            );
            $match->execute(['id' => $matchId]);
            $record = $match->fetch();
            if (!$record) {
                throw new InvalidArgumentException('Match not found.');
            }
            if ($record['status'] === 'completed') {
                throw new RuntimeException('The result is already final.');
            }

            $winner = $teamOneScore > $teamTwoScore
                ? (int) $record['team_one_id']
                : ($teamTwoScore > $teamOneScore ? (int) $record['team_two_id'] : null);

            $result = $pdo->prepare(
                'INSERT INTO match_results
                 (match_id, team_one_score, team_two_score, winner_team_id,
                  result_status, submitted_by)
                 VALUES (:match_id, :team_one_score, :team_two_score, :winner_team_id,
                         "submitted", :submitted_by)
                 ON DUPLICATE KEY UPDATE
                   team_one_score = VALUES(team_one_score),
                   team_two_score = VALUES(team_two_score),
                   winner_team_id = VALUES(winner_team_id),
                   result_status = "submitted",
                   submitted_by = VALUES(submitted_by),
                   submitted_at = NOW()'
            );
            $result->execute([
                'match_id' => $matchId,
                'team_one_score' => $teamOneScore,
                'team_two_score' => $teamTwoScore,
                'winner_team_id' => $winner,
                'submitted_by' => $submittedBy,
            ]);

            $event = $pdo->prepare(
                'INSERT INTO match_events (match_id, event_type, event_data, recorded_by)
                 VALUES (:match_id, "score_submitted", :event_data, :recorded_by)'
            );
            $event->execute([
                'match_id' => $matchId,
                'event_data' => json_encode([
                    'team_one_score' => $teamOneScore,
                    'team_two_score' => $teamTwoScore,
                ], JSON_THROW_ON_ERROR),
                'recorded_by' => $submittedBy,
            ]);

            $updateMatch = $pdo->prepare(
                'UPDATE matches SET status = "completed" WHERE id = :id'
            );
            $updateMatch->execute(['id' => $matchId]);

            self::updateStanding(
                $pdo,
                (int) $record['tournament_id'],
                (int) $record['team_one_id'],
                $teamOneScore,
                $teamTwoScore,
                $winner === (int) $record['team_one_id']
            );
            self::updateStanding(
                $pdo,
                (int) $record['tournament_id'],
                (int) $record['team_two_id'],
                $teamTwoScore,
                $teamOneScore,
                $winner === (int) $record['team_two_id']
            );

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    private static function buildPairs(array $teamIds, string $format): array
    {
        $pairs = [];
        if (in_array($format, ['round_robin', 'league', 'group_knockout'], true)) {
            for ($i = 0; $i < count($teamIds); $i++) {
                for ($j = $i + 1; $j < count($teamIds); $j++) {
                    $pairs[] = [
                        'team_one' => $teamIds[$i],
                        'team_two' => $teamIds[$j],
                        'round' => 'Round robin',
                    ];
                }
            }
            return $pairs;
        }

        for ($i = 0; $i < count($teamIds); $i += 2) {
            if (!isset($teamIds[$i + 1])) {
                break;
            }
            $pairs[] = [
                'team_one' => $teamIds[$i],
                'team_two' => $teamIds[$i + 1],
                'round' => $format === 'double_elimination'
                    ? 'Winner bracket'
                    : 'First round',
            ];
        }
        return $pairs;
    }

    private static function updateStanding(
        PDO $pdo,
        int $tournamentId,
        int $teamId,
        float $for,
        float $against,
        bool $won
    ): void {
        $draw = $for === $against;
        $points = $draw ? 1 : ($won ? 3 : 0);
        $stmt = $pdo->prepare(
            'INSERT INTO tournament_standings
             (tournament_id, team_id, played, won, drawn, lost, points, score_for, score_against)
             VALUES (:tournament_id, :team_id, 1, :won, :drawn, :lost, :points, :for, :against)
             ON DUPLICATE KEY UPDATE
               played = played + 1,
               won = won + VALUES(won),
               drawn = drawn + VALUES(drawn),
               lost = lost + VALUES(lost),
               points = points + VALUES(points),
               score_for = score_for + VALUES(score_for),
               score_against = score_against + VALUES(score_against)'
        );
        $stmt->execute([
            'tournament_id' => $tournamentId,
            'team_id' => $teamId,
            'won' => $won && !$draw ? 1 : 0,
            'drawn' => $draw ? 1 : 0,
            'lost' => !$won && !$draw ? 1 : 0,
            'points' => $points,
            'for' => $for,
            'against' => $against,
        ]);
    }
}

