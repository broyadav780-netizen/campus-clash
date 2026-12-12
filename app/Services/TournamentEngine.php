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

        if (!is_finite($teamOneScore) || !is_finite($teamTwoScore)) {
            throw new InvalidArgumentException('Scores must be finite numbers.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $match = $pdo->prepare(
                'SELECT m.id, m.tournament_id, m.team_one_id, m.team_two_id, m.status,
                        m.round_name, t.organizer_id, t.format
                 FROM matches m JOIN tournaments t ON t.id = m.tournament_id
                 WHERE m.id = :id FOR UPDATE'
            );
            $match->execute(['id' => $matchId]);
            $record = $match->fetch();
            if (!$record) {
                throw new InvalidArgumentException('Match not found.');
            }
            if (!in_array($record['status'], ['scheduled', 'live'], true)) {
                throw new RuntimeException('This match cannot accept another result.');
            }

            $organizer = $pdo->prepare(
                'SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = :user_id AND r.name = "organizer" AND :organizer_user = :owner_id LIMIT 1'
            );
            $organizer->execute([
                'user_id' => $submittedBy,
                'organizer_user' => $submittedBy,
                'owner_id' => $record['organizer_id'],
            ]);
            $isOrganizer = (bool) $organizer->fetchColumn();

            $referee = $pdo->prepare(
                'SELECT 1 FROM user_roles ur
                 JOIN roles r ON r.id = ur.role_id
                 JOIN referee_profiles rp ON rp.user_id = ur.user_id
                 JOIN referee_assignments ra ON ra.referee_user_id = ur.user_id
                 WHERE ur.user_id = :user_id AND r.name = "referee"
                   AND rp.verification_status = "verified"
                   AND ra.match_id = :match_id AND ra.status IN ("assigned", "accepted") LIMIT 1'
            );
            $referee->execute(['user_id' => $submittedBy, 'match_id' => $matchId]);
            if (!$isOrganizer && !$referee->fetchColumn()) {
                throw new RuntimeException('Only the tournament organizer or assigned verified referee can submit this result.');
            }

            $resultExists = $pdo->prepare('SELECT 1 FROM match_results WHERE match_id = :id LIMIT 1');
            $resultExists->execute(['id' => $matchId]);
            if ($resultExists->fetchColumn()) {
                throw new RuntimeException('A result has already been submitted for this match.');
            }

            $draw = $teamOneScore === $teamTwoScore;
            $round = strtolower((string) ($record['round_name'] ?? ''));
            $drawAllowed = in_array($record['format'], ['round_robin', 'league'], true)
                || ($record['format'] === 'group_knockout' && str_contains($round, 'group'));
            if ($draw && !$drawAllowed) {
                throw new InvalidArgumentException('Knockout matches need a decisive result.');
            }
            $winner = $teamOneScore > $teamTwoScore
                ? (int) $record['team_one_id']
                : ($teamTwoScore > $teamOneScore ? (int) $record['team_two_id'] : null);

            $insert = $pdo->prepare(
                'INSERT INTO match_results
                 (match_id, team_one_score, team_two_score, winner_team_id, result_status, submitted_by)
                 VALUES (:match_id, :team_one_score, :team_two_score, :winner_team_id, "submitted", :submitted_by)'
            );
            $insert->execute([
                'match_id' => $matchId,
                'team_one_score' => $teamOneScore,
                'team_two_score' => $teamTwoScore,
                'winner_team_id' => $winner,
                'submitted_by' => $submittedBy,
            ]);

            $event = $pdo->prepare(
                'INSERT INTO match_events (match_id, event_type, event_data, recorded_by)
                 VALUES (:match_id, "result_submitted", :event_data, :recorded_by)'
            );
            $event->execute([
                'match_id' => $matchId,
                'event_data' => json_encode([
                    'team_one_score' => $teamOneScore,
                    'team_two_score' => $teamTwoScore,
                    'state' => 'awaiting_verification',
                ], JSON_THROW_ON_ERROR),
                'recorded_by' => $submittedBy,
            ]);

            $pdo->prepare('UPDATE matches SET status = "awaiting_verification" WHERE id = :id')
                ->execute(['id' => $matchId]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function verifyResult(int $matchId, int $verifiedBy): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $match = $pdo->prepare(
                'SELECT m.id, m.tournament_id, m.team_one_id, m.team_two_id, m.status,
                        t.organizer_id, mr.team_one_score, mr.team_two_score,
                        mr.winner_team_id, mr.result_status
                 FROM matches m JOIN tournaments t ON t.id = m.tournament_id
                 JOIN match_results mr ON mr.match_id = m.id
                 WHERE m.id = :id FOR UPDATE'
            );
            $match->execute(['id' => $matchId]);
            $record = $match->fetch();
            if (!$record) {
                throw new InvalidArgumentException('Submitted result not found.');
            }
            if ($record['status'] !== 'awaiting_verification' || $record['result_status'] !== 'submitted') {
                throw new RuntimeException('This result is not awaiting verification.');
            }

            $organizer = $pdo->prepare(
                'SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = :user_id AND r.name = "organizer" AND :organizer_user = :owner_id LIMIT 1'
            );
            $organizer->execute([
                'user_id' => $verifiedBy,
                'organizer_user' => $verifiedBy,
                'owner_id' => $record['organizer_id'],
            ]);
            if (!$organizer->fetchColumn()) {
                throw new RuntimeException('Only the tournament organizer can verify this result.');
            }

            $update = $pdo->prepare(
                'UPDATE match_results SET result_status = "verified", verified_by = :user_id, verified_at = NOW()
                 WHERE match_id = :match_id AND result_status = "submitted"'
            );
            $update->execute(['user_id' => $verifiedBy, 'match_id' => $matchId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('The result changed before it could be verified.');
            }

            $pdo->prepare('UPDATE matches SET status = "completed" WHERE id = :id')
                ->execute(['id' => $matchId]);

            $event = $pdo->prepare(
                'INSERT INTO match_events (match_id, event_type, event_data, recorded_by)
                 VALUES (:match_id, "result_verified", :event_data, :recorded_by)'
            );
            $event->execute([
                'match_id' => $matchId,
                'event_data' => json_encode([
                    'team_one_score' => $record['team_one_score'],
                    'team_two_score' => $record['team_two_score'],
                    'winner_team_id' => $record['winner_team_id'],
                    'state' => 'completed',
                ], JSON_THROW_ON_ERROR),
                'recorded_by' => $verifiedBy,
            ]);

            $teamOneScore = (float) $record['team_one_score'];
            $teamTwoScore = (float) $record['team_two_score'];
            $winner = $record['winner_team_id'] === null ? null : (int) $record['winner_team_id'];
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
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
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

