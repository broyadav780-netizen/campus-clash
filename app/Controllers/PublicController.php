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
        $statuses = ['published', 'registration_open', 'registration_closed', 'upcoming', 'live', 'completed'];
        $categories = ['sports', 'esports'];
        $sorts = ['start_date', 'registration_deadline', 'registration_fee', 'name'];
        $filters = [
            'search' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120),
            'sport' => trim((string) ($_GET['sport'] ?? '')),
            'category' => in_array($_GET['category'] ?? '', $categories, true) ? (string) $_GET['category'] : '',
            'status' => in_array($_GET['status'] ?? '', $statuses, true) ? (string) $_GET['status'] : '',
            'city' => mb_substr(trim((string) ($_GET['city'] ?? '')), 0, 100),
            'state' => mb_substr(trim((string) ($_GET['state'] ?? '')), 0, 100),
            'college' => trim((string) ($_GET['college'] ?? '')),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
            'fee_min' => trim((string) ($_GET['fee_min'] ?? '')),
            'fee_max' => trim((string) ($_GET['fee_max'] ?? '')),
            'participant_type' => in_array($_GET['participant_type'] ?? '', ['individual', 'team'], true) ? (string) $_GET['participant_type'] : '',
            'sort' => in_array($_GET['sort'] ?? '', $sorts, true) ? (string) $_GET['sort'] : 'start_date',
            'direction' => strtolower((string) ($_GET['direction'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC',
        ];
        $page = max(1, min(100000, (int) ($_GET['page'] ?? 1)));
        $perPage = 12;
        $tournaments = [];
        $sports = [];
        $colleges = [];
        $total = 0;
        $error = null;
        try {
            $pdo = Database::connection();
            $conditions = ["t.status NOT IN ('draft','cancelled')"];
            $params = [];
            if ($filters['search'] !== '') {
                $conditions[] = '(t.name LIKE :search_name OR t.description LIKE :search_description OR s.name LIKE :search_sport OR t.venue LIKE :search_venue OR t.city LIKE :search_city OR t.state LIKE :search_state)';
                $term = '%' . $filters['search'] . '%';
                foreach (['search_name', 'search_description', 'search_sport', 'search_venue', 'search_city', 'search_state'] as $key) {
                    $params[$key] = $term;
                }
            }
            if ($filters['sport'] !== '') {
                $conditions[] = 's.slug = :sport_slug';
                $params['sport_slug'] = $filters['sport'];
            }
            if ($filters['category'] !== '') {
                $conditions[] = 's.category = :sport_category';
                $params['sport_category'] = $filters['category'];
            }
            if ($filters['status'] !== '') {
                $conditions[] = 't.status = :tournament_status';
                $params['tournament_status'] = $filters['status'];
            }
            foreach (['city', 'state'] as $location) {
                if ($filters[$location] !== '') {
                    $conditions[] = 't.' . $location . ' LIKE :' . $location;
                    $params[$location] = '%' . $filters[$location] . '%';
                }
            }
            if ($filters['date_from'] !== '' && $this->isValidDate($filters['date_from'])) {
                $conditions[] = 't.start_date >= :date_from';
                $params['date_from'] = $filters['date_from'];
            }
            if ($filters['date_to'] !== '' && $this->isValidDate($filters['date_to'])) {
                $conditions[] = 't.start_date <= :date_to';
                $params['date_to'] = $filters['date_to'];
            }
            if ($filters['fee_min'] !== '' && is_numeric($filters['fee_min']) && (float) $filters['fee_min'] >= 0) {
                $conditions[] = 't.registration_fee >= :fee_min';
                $params['fee_min'] = min((float) $filters['fee_min'], 100000000);
            }
            if ($filters['fee_max'] !== '' && is_numeric($filters['fee_max']) && (float) $filters['fee_max'] >= 0) {
                $conditions[] = 't.registration_fee <= :fee_max';
                $params['fee_max'] = min((float) $filters['fee_max'], 100000000);
            }
            if ($filters['participant_type'] !== '') {
                $conditions[] = 't.participant_type = :participant_type';
                $params['participant_type'] = $filters['participant_type'];
            }
            if ($filters['college'] !== '') {
                $conditions[] = "(EXISTS (SELECT 1 FROM tournament_registrations r JOIN student_profiles sp ON sp.user_id = r.user_id JOIN colleges c ON c.id = sp.college_id WHERE r.tournament_id = t.id AND r.status = 'approved' AND c.slug = :college_individual) OR EXISTS (SELECT 1 FROM tournament_registrations rt JOIN team_members tm ON tm.team_id = rt.team_id AND tm.removed_at IS NULL JOIN student_profiles spt ON spt.user_id = tm.user_id JOIN colleges ct ON ct.id = spt.college_id WHERE rt.tournament_id = t.id AND rt.status = 'approved' AND ct.slug = :college_team))";
                $params['college_individual'] = $filters['college'];
                $params['college_team'] = $filters['college'];
            }

            $where = implode(' AND ', $conditions);
            $count = $pdo->prepare("SELECT COUNT(*) FROM tournaments t JOIN sports s ON s.id = t.sport_id WHERE {$where}");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $sort = ['start_date' => 't.start_date', 'registration_deadline' => 't.registration_deadline', 'registration_fee' => 't.registration_fee', 'name' => 't.name'][$filters['sort']];
            $offset = ($page - 1) * $perPage;
            $stmt = $pdo->prepare(
                "SELECT t.id, t.name, t.slug, t.status, t.start_date, t.end_date,
                        t.registration_deadline, t.registration_fee, t.participant_type,
                        t.venue, t.city, t.state, t.banner_path, s.name AS sport_name,
                        s.category AS sport_category
                 FROM tournaments t JOIN sports s ON s.id = t.sport_id
                 WHERE {$where} ORDER BY {$sort} {$filters['direction']}, t.id DESC
                 LIMIT {$perPage} OFFSET {$offset}"
            );
            $stmt->execute($params);
            $tournaments = $stmt->fetchAll();
            $sports = $pdo->query('SELECT name, slug, category FROM sports WHERE is_active = 1 ORDER BY category, name')->fetchAll();
            $colleges = $pdo->query('SELECT name, slug FROM colleges WHERE verification_status = "verified" ORDER BY name')->fetchAll();
        } catch (RuntimeException $exception) {
            $error = 'Tournament search is temporarily unavailable.';
        }

        View::render('pages/tournaments', [
            'title' => 'Discover tournaments',
            'filters' => $filters,
            'tournaments' => $tournaments,
            'sports' => $sports,
            'colleges' => $colleges,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'error' => $error,
        ]);
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public function tournamentDetails(): void
    {
        $slug = (string) ($_GET['slug'] ?? '');
        $tournament = null;
        $rules = [];
        $matches = [];
        $teams = [];
        $registration = null;
        $error = null;
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'SELECT t.*, s.name AS sport_name, s.category AS sport_category,
                        u.name AS organizer_name,
                        CASE WHEN op.verification_status = "verified" THEN 1 ELSE 0 END AS organizer_verified
                 FROM tournaments t
                 INNER JOIN sports s ON s.id = t.sport_id
                 INNER JOIN users u ON u.id = t.organizer_id
                 LEFT JOIN organizer_profiles op ON op.user_id = u.id
                 WHERE t.slug = :slug AND t.status NOT IN ("draft", "cancelled") LIMIT 1'
            );
            $stmt->execute(['slug' => $slug]);
            $tournament = $stmt->fetch();
            if (!$tournament) {
                http_response_code(404);
            } else {
                $ruleQuery = $pdo->prepare('SELECT title, content FROM tournament_rules WHERE tournament_id = :id ORDER BY sort_order, id');
                $ruleQuery->execute(['id' => $tournament['id']]);
                $rules = $ruleQuery->fetchAll();

                $matchQuery = $pdo->prepare(
                    'SELECT m.id, m.name, m.round_name, m.status, m.scheduled_at,
                            t1.name AS team_one, t2.name AS team_two,
                            mr.team_one_score, mr.team_two_score
                     FROM matches m
                     JOIN teams t1 ON t1.id = m.team_one_id
                     JOIN teams t2 ON t2.id = m.team_two_id
                     LEFT JOIN match_results mr ON mr.match_id = m.id AND mr.result_status = "verified"
                     WHERE m.tournament_id = :id
                     ORDER BY m.scheduled_at IS NULL, m.scheduled_at, m.id LIMIT 60'
                );
                $matchQuery->execute(['id' => $tournament['id']]);
                $matches = $matchQuery->fetchAll();

                if (current_user() !== null && has_role('student')) {
                    $teamQuery = $pdo->prepare(
                        'SELECT t.id, t.name, COUNT(tm.id) AS roster_size
                         FROM teams t
                         JOIN team_members tm ON tm.team_id = t.id AND tm.removed_at IS NULL
                         WHERE t.captain_user_id = :user_id AND t.sport_id = :sport_id AND t.status = "active"
                         GROUP BY t.id, t.name ORDER BY t.name'
                    );
                    $teamQuery->execute(['user_id' => current_user()['id'], 'sport_id' => $tournament['sport_id']]);
                    $teams = $teamQuery->fetchAll();

                    $registrationQuery = $pdo->prepare(
                        'SELECT id, registration_type, status, payment_status, fee_amount
                         FROM tournament_registrations
                         WHERE tournament_id = :tournament_id AND user_id = :user_id
                           AND status IN ("pending", "approved", "waitlisted")
                         ORDER BY registered_at DESC LIMIT 1'
                    );
                    $registrationQuery->execute([
                        'tournament_id' => $tournament['id'],
                        'user_id' => current_user()['id'],
                    ]);
                    $registration = $registrationQuery->fetch() ?: null;
                }
            }
        } catch (RuntimeException $exception) {
            $error = 'Tournament details are temporarily unavailable.';
        }
        View::render('pages/tournament-details', [
            'title' => $tournament['name'] ?? 'Tournament',
            'tournament' => $tournament,
            'rules' => $rules,
            'matches' => $matches,
            'teams' => $teams,
            'registration' => $registration,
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
        $matches = [];
        $error = null;
        if ($page === 'live-matches') {
            try {
                $matches = Database::connection()->query(
                    'SELECT m.id, m.name, m.status, m.scheduled_at, m.venue,
                            t.name AS tournament_name, t1.name AS team_one, t2.name AS team_two,
                            mr.team_one_score, mr.team_two_score
                     FROM matches m
                     JOIN tournaments t ON t.id = m.tournament_id
                     JOIN teams t1 ON t1.id = m.team_one_id
                     JOIN teams t2 ON t2.id = m.team_two_id
                     LEFT JOIN match_results mr ON mr.match_id = m.id AND mr.result_status = "verified"
                     WHERE m.status IN ("scheduled", "live", "completed")
                       AND t.status NOT IN ("draft", "cancelled")
                     ORDER BY CASE WHEN m.status = "live" THEN 0 WHEN m.status = "scheduled" THEN 1 ELSE 2 END,
                              CASE WHEN m.status = "completed" THEN m.scheduled_at END DESC,
                              CASE WHEN m.status <> "completed" THEN m.scheduled_at END ASC
                     LIMIT 50'
                )->fetchAll();
            } catch (RuntimeException) {
                $error = 'The match centre is temporarily unavailable.';
            }
        }
        View::render('pages/generic', [
            'title' => $meta['title'],
            'lead' => $meta['lead'],
            'page' => $page,
            'matches' => $matches,
            'error' => $error,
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
                 ORDER BY (m.status = "live") DESC, m.scheduled_at ASC LIMIT 6'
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

