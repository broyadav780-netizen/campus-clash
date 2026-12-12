<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\RegistrationReviewService;
use App\Services\TournamentEngine;
use App\View;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class TournamentController
{
    public function showCreate(): void
    {
        require_role('organizer');
        $sports = [];
        try {
            $sports = Database::connection()->query(
                'SELECT id, name FROM sports WHERE is_active = 1 ORDER BY name'
            )->fetchAll();
        } catch (RuntimeException $exception) {
            flash('error', $exception->getMessage());
        }
        View::render('pages/tournament-form', [
            'title' => 'Create tournament',
            'sports' => $sports,
        ]);
    }

    public function create(): void
    {
        require_role('organizer');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $name = trim((string) ($_POST['name'] ?? ''));
            $sportId = (int) ($_POST['sport_id'] ?? 0);
            $startDate = (string) ($_POST['start_date'] ?? '');
            $endDate = (string) ($_POST['end_date'] ?? '');
            $registrationDeadline = (string) ($_POST['registration_deadline'] ?? '');
            $participantType = (string) ($_POST['participant_type'] ?? 'team');
            $format = (string) ($_POST['format'] ?? 'single_elimination');
            $maxParticipants = filter_var($_POST['max_participants'] ?? null, FILTER_VALIDATE_INT);
            $fee = filter_var($_POST['registration_fee'] ?? '0', FILTER_VALIDATE_FLOAT);
            $maxTeamsValue = trim((string) ($_POST['max_teams'] ?? ''));
            $maxTeams = $maxTeamsValue === '' ? null : filter_var($maxTeamsValue, FILTER_VALIDATE_INT);
            $rosterLimitValue = trim((string) ($_POST['roster_limit'] ?? ''));
            $rosterLimit = $rosterLimitValue === '' ? null : filter_var($rosterLimitValue, FILTER_VALIDATE_INT);
            if ($name === '' || $sportId <= 0 || !$startDate || !$endDate || !$registrationDeadline) {
                throw new InvalidArgumentException('Complete all required tournament fields.');
            }
            if (!$this->isValidDate($startDate) || !$this->isValidDate($endDate) || !$this->isValidDate($registrationDeadline)) {
                throw new InvalidArgumentException('Enter valid tournament dates.');
            }
            if ($endDate < $startDate || $registrationDeadline > $startDate) {
                throw new InvalidArgumentException('Check the tournament and registration dates.');
            }
            if (!in_array($participantType, ['individual', 'team'], true) ||
                !in_array($format, ['single_elimination', 'double_elimination', 'round_robin', 'league', 'group_knockout'], true) ||
                $maxParticipants === false || $maxParticipants < 1 || $fee === false || $fee < 0 || $fee > 99999999.99 ||
                ($maxTeamsValue !== '' && ($maxTeams === false || $maxTeams < 2)) ||
                ($rosterLimitValue !== '' && ($rosterLimit === false || $rosterLimit < 1))) {
                throw new InvalidArgumentException('Check the tournament type, format, participant limit, team limit, and fee.');
            }

            $baseSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            $baseSlug = $baseSlug !== '' ? $baseSlug : 'tournament';
            $slug = $baseSlug . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
            $pdo = Database::connection();
            $pdo->beginTransaction();
            $sport = $pdo->prepare('SELECT id FROM sports WHERE id = :id AND is_active = 1 LIMIT 1');
            $sport->execute(['id' => $sportId]);
            if (!$sport->fetch()) {
                throw new InvalidArgumentException('Choose an active sport or esports category.');
            }
            $stmt = $pdo->prepare(
                'INSERT INTO tournaments
                 (organizer_id, sport_id, name, slug, description, registration_fee,
                  start_date, end_date, registration_deadline, max_participants, max_teams, roster_limit,
                  participant_type, format, venue, city, state, status)
                 VALUES
                 (:organizer_id, :sport_id, :name, :slug, :description, :registration_fee,
                  :start_date, :end_date, :registration_deadline, :max_participants, :max_teams, :roster_limit,
                  :participant_type, :format, :venue, :city, :state, :status)'
            );
            $stmt->execute([
                'organizer_id' => current_user()['id'],
                'sport_id' => $sportId,
                'name' => $name,
                'slug' => $slug,
                'description' => trim((string) ($_POST['description'] ?? '')),
                'registration_fee' => $fee,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'registration_deadline' => $registrationDeadline . ' 23:59:59',
                'max_participants' => $maxParticipants,
                'max_teams' => $maxTeams,
                'roster_limit' => $rosterLimit,
                'participant_type' => $participantType,
                'format' => $format,
                'venue' => trim((string) ($_POST['venue'] ?? '')),
                'city' => trim((string) ($_POST['city'] ?? '')) ?: null,
                'state' => trim((string) ($_POST['state'] ?? '')) ?: null,
                'status' => 'draft',
            ]);
            $rules = trim((string) ($_POST['rules'] ?? ''));
            if ($rules !== '') {
                if (strlen($rules) > 10000) {
                    throw new InvalidArgumentException('Rules must be no more than 10,000 characters.');
                }
                $rule = $pdo->prepare('INSERT INTO tournament_rules (tournament_id, title, content) VALUES (:id, :title, :content)');
                $rule->execute(['id' => $pdo->lastInsertId(), 'title' => 'Rules and regulations', 'content' => $rules]);
            }
            $pdo->commit();
            flash('success', 'Tournament created as a draft.');
            redirect('/organizer/manage-tournaments');
        } catch (PDOException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Campus Clash tournament creation database error.');
            flash('error', 'The tournament could not be saved. Please try again.');
            redirect('/organizer/create-tournament');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', $exception->getMessage());
            redirect('/organizer/create-tournament');
        } catch (\Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Campus Clash tournament creation failed.');
            flash('error', 'The tournament could not be saved. Check your fields and try again.');
            redirect('/organizer/create-tournament');
        }
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public function generateFixtures(): void
        {
            require_role('organizer');
            if (!verify_csrf()) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }
            try {
                $count = TournamentEngine::generateFixtures(
                    (int) ($_POST['tournament_id'] ?? 0),
                    (string) ($_POST['format'] ?? '')
                );
                flash('success', $count . ' fixtures generated.');
            } catch (InvalidArgumentException | RuntimeException $exception) {
                flash('error', $exception->getMessage());
            }
            redirect('/organizer/fixtures');
        }

        public function submitResult(): void
        {
        require_login();
        if (!has_role('referee') && !has_role('organizer')) {
                http_response_code(403);
                exit('Forbidden');
            }
            if (!verify_csrf()) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }
            try {
            $teamOneScore = filter_var($_POST['team_one_score'] ?? null, FILTER_VALIDATE_FLOAT);
            $teamTwoScore = filter_var($_POST['team_two_score'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($teamOneScore === false || $teamTwoScore === false) {
                throw new InvalidArgumentException('Enter a valid score for both teams.');
            }
                TournamentEngine::submitResult(
                    (int) ($_POST['match_id'] ?? 0),
                (float) $teamOneScore,
                (float) $teamTwoScore,
                    current_user()['id']
                );
            flash('success', 'Result submitted for organizer verification. Standings update after verification.');
            } catch (InvalidArgumentException | RuntimeException $exception) {
                flash('error', $exception->getMessage());
            }
            redirect('/referee/submit-result');
    }

    public function verifyResult(): void
    {
        require_role('organizer');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            TournamentEngine::verifyResult((int) ($_POST['match_id'] ?? 0), (int) current_user()['id']);
            flash('success', 'Result verified. Match history and standings have been updated.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
        }
        redirect('/organizer/results');
    }

    public function reviewRegistration(): void
    {
        require_role('organizer');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            RegistrationReviewService::review(
                (int) ($_POST['registration_id'] ?? 0),
                (int) current_user()['id'],
                (string) ($_POST['decision'] ?? ''),
                (string) ($_POST['review_note'] ?? '')
            );
            flash('success', 'Registration review saved and the entrant was notified.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
        }
        redirect('/organizer/registrations');
    }

    public function publish(): void
    {
        require_role('organizer');
        if (!verify_csrf()) { http_response_code(403); exit('Invalid CSRF token.'); }
        try {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT t.id, t.status, t.start_date, t.registration_deadline, op.verification_status FROM tournaments t JOIN organizer_profiles op ON op.user_id = t.organizer_id WHERE t.id = :id AND t.organizer_id = :owner FOR UPDATE');
            $stmt->execute(['id' => (int) ($_POST['tournament_id'] ?? 0), 'owner' => (int) current_user()['id']]);
            $row = $stmt->fetch();
            if (!$row || $row['status'] !== 'draft') throw new InvalidArgumentException('Only your draft tournaments can be published.');
            if ($row['verification_status'] !== 'verified') throw new InvalidArgumentException('Organizer verification is required before publishing.');
            if ($row['start_date'] < date('Y-m-d') || strtotime($row['registration_deadline']) <= time()) throw new InvalidArgumentException('Set a future tournament date and registration deadline before publishing.');
            $update = $pdo->prepare('UPDATE tournaments SET status = "registration_open" WHERE id = :id');
            $update->execute(['id' => $row['id']]);
            $pdo->commit();
            flash('success', 'Tournament published and registration opened.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            flash('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('Campus Clash tournament publishing failed.');
            flash('error', 'The tournament could not be published. Please try again.');
        }
        redirect('/organizer/manage-tournaments');
    }
}

