<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\TournamentRegistrationService;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class TournamentRegistrationController
{
    public function register(): void
    {
        require_role('student');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }

        $tournamentId = filter_var($_POST['tournament_id'] ?? null, FILTER_VALIDATE_INT);
        $teamIdValue = trim((string) ($_POST['team_id'] ?? ''));
        $teamId = $teamIdValue === '' ? null : filter_var($teamIdValue, FILTER_VALIDATE_INT);
        if ($tournamentId === false || ($teamIdValue !== '' && ($teamId === false || $teamId < 1))) {
            flash('error', 'Choose a valid tournament entry.');
            redirect('/tournaments');
        }

        $slug = '';
        try {
            $query = Database::connection()->prepare('SELECT slug FROM tournaments WHERE id = :id LIMIT 1');
            $query->execute(['id' => $tournamentId]);
            $slug = (string) $query->fetchColumn();
            if ($slug === '') {
                throw new InvalidArgumentException('Tournament not found.');
            }
            TournamentRegistrationService::register(
                (int) current_user()['id'],
                (int) $tournamentId,
                $teamId === null ? null : (int) $teamId
            );
            flash('success', 'Registration submitted for organizer review. Any listed fee remains pending until its payment is verified.');
        } catch (PDOException) {
            error_log('Campus Clash registration database error.');
            flash('error', 'Registration could not be saved. Please try again.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
        }

        redirect($slug !== '' ? '/tournament-details?slug=' . rawurlencode($slug) : '/tournaments');
    }
}
