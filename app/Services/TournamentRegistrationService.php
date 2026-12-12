<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class TournamentRegistrationService
{
    public static function register(int $userId, int $tournamentId, ?int $teamId = null): int
    {
        if ($userId < 1 || $tournamentId < 1) {
            throw new InvalidArgumentException('Choose a valid tournament.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            // Lock the tournament row so simultaneous requests cannot exceed its published limits.
            $query = $pdo->prepare(
                'SELECT id, sport_id, status, participant_type, registration_deadline,
                        registration_fee, max_participants, max_teams, roster_limit
                 FROM tournaments WHERE id = :id FOR UPDATE'
            );
            $query->execute(['id' => $tournamentId]);
            $tournament = $query->fetch();
            if (!$tournament) {
                throw new InvalidArgumentException('Tournament not found.');
            }
            if ($tournament['status'] !== 'registration_open' || strtotime((string) $tournament['registration_deadline']) <= time()) {
                throw new InvalidArgumentException('Registration is closed for this tournament.');
            }

            if ($tournament['participant_type'] === 'individual') {
                if ($teamId !== null) {
                    throw new InvalidArgumentException('This tournament accepts individual registrations.');
                }
                $used = $pdo->prepare(
                    'SELECT COUNT(*) FROM tournament_registrations
                     WHERE tournament_id = :tournament_id
                       AND registration_type = "individual"
                       AND status IN ("pending", "approved")'
                );
                $used->execute(['tournament_id' => $tournamentId]);
                if ((int) $used->fetchColumn() >= (int) $tournament['max_participants']) {
                    throw new RuntimeException('This tournament has reached its participant limit.');
                }
                $entrantType = 'individual';
            } else {
                if ($teamId === null || $teamId < 1) {
                    throw new InvalidArgumentException('Choose one of your eligible teams.');
                }
                $teamQuery = $pdo->prepare(
                    'SELECT id, captain_user_id, sport_id FROM teams
                     WHERE id = :team_id AND status = "active" FOR UPDATE'
                );
                $teamQuery->execute(['team_id' => $teamId]);
                $team = $teamQuery->fetch();
                if (!$team || (int) $team['captain_user_id'] !== $userId || (int) $team['sport_id'] !== (int) $tournament['sport_id']) {
                    throw new InvalidArgumentException('Only the captain of an active team in this sport can register it.');
                }

                $roster = $pdo->prepare(
                    'SELECT COUNT(*) FROM team_members WHERE team_id = :team_id AND removed_at IS NULL'
                );
                $roster->execute(['team_id' => $teamId]);
                $teamSize = (int) $roster->fetchColumn();
                if ($teamSize < 1) {
                    throw new InvalidArgumentException('The team must have at least one active member.');
                }
                if ($tournament['roster_limit'] !== null && $teamSize > (int) $tournament['roster_limit']) {
                    throw new InvalidArgumentException('This team exceeds the tournament roster limit.');
                }

                $overlap = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM tournament_registrations existing
                     JOIN team_members existing_member
                       ON existing_member.team_id = existing.team_id AND existing_member.removed_at IS NULL
                     JOIN team_members candidate_member
                       ON candidate_member.user_id = existing_member.user_id
                      AND candidate_member.team_id = :candidate_team AND candidate_member.removed_at IS NULL
                     WHERE existing.tournament_id = :tournament_id
                       AND existing.status IN ("pending", "approved")
                       AND existing.team_id <> :candidate_team_again'
                );
                $overlap->execute([
                    'candidate_team' => $teamId,
                    'tournament_id' => $tournamentId,
                    'candidate_team_again' => $teamId,
                ]);
                if ((int) $overlap->fetchColumn() > 0) {
                    throw new InvalidArgumentException('A player on this roster is already registered with another team in this tournament.');
                }

                $activeTeams = $pdo->prepare(
                    'SELECT COUNT(*) FROM tournament_registrations
                     WHERE tournament_id = :tournament_id AND registration_type = "team"
                       AND status IN ("pending", "approved")'
                );
                $activeTeams->execute(['tournament_id' => $tournamentId]);
                $teamCount = (int) $activeTeams->fetchColumn();
                if ($tournament['max_teams'] !== null && $teamCount >= (int) $tournament['max_teams']) {
                    throw new RuntimeException('This tournament has reached its team limit.');
                }

                $activePlayers = $pdo->prepare(
                    'SELECT COUNT(*) FROM tournament_registrations r
                     JOIN team_members tm ON tm.team_id = r.team_id AND tm.removed_at IS NULL
                     WHERE r.tournament_id = :tournament_id AND r.registration_type = "team"
                       AND r.status IN ("pending", "approved")'
                );
                $activePlayers->execute(['tournament_id' => $tournamentId]);
                if ((int) $activePlayers->fetchColumn() + $teamSize > (int) $tournament['max_participants']) {
                    throw new RuntimeException('This tournament has reached its player limit.');
                }
                $entrantType = 'team';
            }

            $insert = $pdo->prepare(
                'INSERT INTO tournament_registrations
                 (tournament_id, user_id, team_id, registration_type, status, payment_status, fee_amount)
                 VALUES (:tournament_id, :user_id, :team_id, :registration_type, "pending", :payment_status, :fee_amount)'
            );
            $insert->execute([
                'tournament_id' => $tournamentId,
                'user_id' => $userId,
                'team_id' => $teamId,
                'registration_type' => $entrantType,
                'payment_status' => (float) $tournament['registration_fee'] > 0 ? 'pending' : 'not_required',
                'fee_amount' => $tournament['registration_fee'],
            ]);
            $registrationId = (int) $pdo->lastInsertId();
            $pdo->commit();
            return $registrationId;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception instanceof PDOException && (string) $exception->getCode() === '23000') {
                throw new InvalidArgumentException('This entrant already has an active registration.');
            }
            throw $exception;
        }
    }
}
