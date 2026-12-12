<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\View;
use RuntimeException;

final class PublicController
{
    public function home(): void
    {
        $data = $this->publicData();
        View::render('pages/home', $data);
    }

    public function tournaments(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['q'] ?? '')),
            'sport' => trim((string) ($_GET['sport'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
            'city' => trim((string) ($_GET['city'] ?? '')),
        ];
        $tournaments = [];
        $error = null;
        try {
            $sql = 'SELECT t.id, t.name, t.slug, t.status, t.start_date, t.end_date,
                           t.registration_fee, t.venue, t.banner_path, s.name AS sport_name
                    FROM tournaments t
                    INNER JOIN sports s ON s.id = t.sport_id
                    WHERE t.status IN ("published","registration_open","upcoming","live")
                      AND (:search_blank = "" OR t.name LIKE CONCAT("%", :search, "%"))
                      AND (:sport_blank = "" OR s.slug = :sport)
                      AND (:status_blank = "" OR t.status = :status)
                      AND (:city_blank = "" OR t.venue LIKE CONCAT("%", :city, "%"))
                    ORDER BY t.start_date ASC LIMIT 24';
            $stmt = Database::connection()->prepare($sql);
            $stmt->execute([
                'search_blank' => $filters['search'],
                'search' => $filters['search'],
                'sport_blank' => $filters['sport'],
                'sport' => $filters['sport'],
                'status_blank' => $filters['status'],
                'status' => $filters['status'],
                'city_blank' => $filters['city'],
                'city' => $filters['city'],
            ]);
            $tournaments = $stmt->fetchAll();
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        View::render('pages/tournaments', [
            'title' => 'Discover tournaments',
            'filters' => $filters,
            'tournaments' => $tournaments,
            'error' => $error,
        ]);
    }

    public function tournamentDetails(): void
    {
        $slug = (string) ($_GET['slug'] ?? '');
        $tournament = null;
        $error = null;
        try {
            $stmt = Database::connection()->prepare(
                'SELECT t.*, s.name AS sport_name, u.name AS organizer_name
                 FROM tournaments t
                 INNER JOIN sports s ON s.id = t.sport_id
                 INNER JOIN users u ON u.id = t.organizer_id
                 WHERE t.slug = :slug LIMIT 1'
            );
            $stmt->execute(['slug' => $slug]);
            $tournament = $stmt->fetch();
            if (!$tournament) {
                http_response_code(404);
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
        View::render('pages/tournament-details', [
            'title' => $tournament['name'] ?? 'Tournament',
            'tournament' => $tournament,
            'error' => $error,
        ]);
    }

    public function staticPage(string $page): void
    {
        $pages = [
            'about' => ['title' => 'About Campus Clash', 'lead' => 'A verified college tournament network.'],
            'sports' => ['title' => 'Sports', 'lead' => 'Discover college sports tournaments.'],
            'esports' => ['title' => 'Esports', 'lead' => 'Compete in campus esports events.'],
            'colleges' => ['title' => 'Colleges', 'lead' => 'Browse participating institutions.'],
            'leaderboard' => ['title' => 'Leaderboard', 'lead' => 'Transparent verified rankings.'],
            'live-matches' => ['title' => 'Live matches', 'lead' => 'Follow official match updates.'],
            'contact' => ['title' => 'Contact', 'lead' => 'Talk to the Campus Clash team.'],
            'privacy-policy' => ['title' => 'Privacy policy', 'lead' => 'How Campus Clash handles your data.'],
            'terms' => ['title' => 'Terms', 'lead' => 'Rules for using Campus Clash.'],
        ];
        $meta = $pages[$page] ?? ['title' => 'Campus Clash', 'lead' => ''];
        View::render('pages/generic', [
            'title' => $meta['title'],
            'lead' => $meta['lead'],
            'page' => $page,
        ]);
    }

    private function publicData(): array
    {
        $sports = [];
        $tournaments = [];
        $matches = [];
        $colleges = [];
        $error = null;
        try {
            $pdo = Database::connection();
            $sports = $pdo->query(
                'SELECT id, name, slug, category FROM sports WHERE is_active = 1 ORDER BY category, name'
            )->fetchAll();
            $tournaments = $pdo->query(
                'SELECT t.id, t.name, t.slug, t.status, t.start_date, t.registration_fee,
                        t.venue, s.name AS sport_name
                 FROM tournaments t INNER JOIN sports s ON s.id = t.sport_id
                 WHERE t.status IN ("published","registration_open","upcoming","live")
                 ORDER BY t.start_date ASC LIMIT 6'
            )->fetchAll();
            $matches = $pdo->query(
                'SELECT m.id, m.name, m.status, m.scheduled_at, m.venue,
                        t1.name AS team_one, t2.name AS team_two
                 FROM matches m
                 INNER JOIN teams t1 ON t1.id = m.team_one_id
                 INNER JOIN teams t2 ON t2.id = m.team_two_id
                 WHERE m.status IN ("scheduled","live")
                 ORDER BY m.scheduled_at ASC LIMIT 6'
            )->fetchAll();
            $colleges = $pdo->query(
                'SELECT id, name, city, state FROM colleges
                 WHERE verification_status = "verified" ORDER BY name LIMIT 6'
            )->fetchAll();
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
        return [
            'title' => 'Campus Clash',
            'sports' => $sports,
            'tournaments' => $tournaments,
            'matches' => $matches,
            'colleges' => $colleges,
            'error' => $error,
        ];
    }
}

