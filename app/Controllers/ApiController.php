<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use RuntimeException;

final class ApiController
{
    public function tournaments(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        try {
            $query = trim((string) ($_GET['q'] ?? ''));
            $stmt = Database::connection()->prepare(
                'SELECT t.id, t.name, t.slug, t.status, t.start_date, t.venue,
                        s.name AS sport_name
                 FROM tournaments t INNER JOIN sports s ON s.id = t.sport_id
                 WHERE t.status NOT IN ("draft", "cancelled")
                   AND (:query_blank = "" OR t.name LIKE CONCAT("%", :query, "%"))
                 ORDER BY t.start_date ASC LIMIT 20'
            );
            $stmt->execute(['query_blank' => $query, 'query' => $query]);
            echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
        } catch (RuntimeException $exception) {
            http_response_code(503);
            error_log('Campus Clash tournament API unavailable.');
            echo json_encode(['ok' => false, 'error' => 'Tournament search is temporarily unavailable.']);
        }
    }

    public function liveMatches(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        try {
            $stmt = Database::connection()->query(
                'SELECT m.id, m.name, m.status, m.scheduled_at, m.venue,
                        t.name AS tournament_name,
                        t1.name AS team_one, t2.name AS team_two,
                        mr.team_one_score, mr.team_two_score
                 FROM matches m
                 INNER JOIN tournaments t ON t.id = m.tournament_id
                 INNER JOIN teams t1 ON t1.id = m.team_one_id
                 INNER JOIN teams t2 ON t2.id = m.team_two_id
                 LEFT JOIN match_results mr ON mr.match_id = m.id AND mr.result_status = "verified"
                 WHERE m.status IN ("scheduled","live","completed")
                   AND t.status NOT IN ("draft", "cancelled")
                 ORDER BY CASE WHEN m.status = "live" THEN 0 WHEN m.status = "scheduled" THEN 1 ELSE 2 END,
                          CASE WHEN m.status = "completed" THEN m.scheduled_at END DESC,
                          CASE WHEN m.status <> "completed" THEN m.scheduled_at END ASC
                 LIMIT 20'
            );
            echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
        } catch (RuntimeException $exception) {
            http_response_code(503);
            error_log('Campus Clash match API unavailable.');
            echo json_encode(['ok' => false, 'error' => 'Match centre is temporarily unavailable.']);
        }
    }
}

