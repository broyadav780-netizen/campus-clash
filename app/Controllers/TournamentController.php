<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\TournamentEngine;
use App\View;
use InvalidArgumentException;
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
            if ($name === '' || $sportId <= 0 || !$startDate || !$endDate || !$registrationDeadline) {
                throw new InvalidArgumentException('Complete all required tournament fields.');
            }
            if ($endDate < $startDate || $registrationDeadline > $startDate) {
                throw new InvalidArgumentException('Check the tournament and registration dates.');
            }

            $baseSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            $slug = $baseSlug . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO tournaments
                 (organizer_id, sport_id, name, slug, description, registration_fee,
                  start_date, end_date, registration_deadline, max_participants,
                  participant_type, venue, status)
                 VALUES
                 (:organizer_id, :sport_id, :name, :slug, :description, :registration_fee,
                  :start_date, :end_date, :registration_deadline, :max_participants,
                  :participant_type, :venue, :status)'
            );
            $stmt->execute([
                'organizer_id' => current_user()['id'],
                'sport_id' => $sportId,
                'name' => $name,
                'slug' => $slug,
                'description' => trim((string) ($_POST['description'] ?? '')),
                'registration_fee' => max(0, (float) ($_POST['registration_fee'] ?? 0)),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'registration_deadline' => $registrationDeadline,
                'max_participants' => max(1, (int) ($_POST['max_participants'] ?? 1)),
                'participant_type' => (string) ($_POST['participant_type'] ?? 'team'),
                'venue' => trim((string) ($_POST['venue'] ?? '')),
                'status' => 'draft',
            ]);
            flash('success', 'Tournament created as a draft.');
            redirect('/organizer/manage-tournaments');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
            redirect('/organizer/create-tournament');
        }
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
            if (!has_role('referee') && !has_role('organizer') && !has_role('admin')) {
                http_response_code(403);
                exit('Forbidden');
            }
            if (!verify_csrf()) {
                http_response_code(403);
                exit('Invalid CSRF token.');
            }
            try {
                TournamentEngine::submitResult(
                    (int) ($_POST['match_id'] ?? 0),
                    (float) ($_POST['team_one_score'] ?? -1),
                    (float) ($_POST['team_two_score'] ?? -1),
                    current_user()['id']
                );
                flash('success', 'Result submitted and standings updated.');
            } catch (InvalidArgumentException | RuntimeException $exception) {
                flash('error', $exception->getMessage());
            }
            redirect('/referee/submit-result');
    }
}

