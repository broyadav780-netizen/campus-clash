<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\View;
use RuntimeException;

final class DashboardController
{
    private const TITLES = [
        'dashboard' => 'Dashboard', 'profile' => 'Profile', 'my-events' => 'My events',
        'my-teams' => 'My teams', 'my-matches' => 'My matches', 'certificates' => 'Certificates',
        'notifications' => 'Notifications', 'settings' => 'Settings',
        'create-tournament' => 'Create tournament', 'manage-tournaments' => 'Manage tournaments',
        'registrations' => 'Registrations', 'teams' => 'Teams', 'fixtures' => 'Fixtures',
        'results' => 'Results', 'analytics' => 'Analytics', 'matches' => 'Matches',
        'submit-result' => 'Submit result', 'history' => 'History', 'users' => 'Users',
        'colleges' => 'Colleges', 'organizers' => 'Organizers', 'tournaments' => 'Tournaments',
        'sports' => 'Sports', 'reports' => 'Reports', 'announcements' => 'Announcements',
        'audit-logs' => 'Audit logs',
    ];

    public function show(string $role, string $page): void
    {
        require_role($role);
        $data = [
            'title' => self::TITLES[$page] ?? 'Dashboard',
            'role' => $role,
            'page' => $page,
            'user' => current_user(),
            'stats' => [],
            'records' => [],
            'columns' => [],
            'teams' => [],
            'invitations' => [],
            'sports' => [],
            'colleges' => [],
            'profile' => null,
            'error' => null,
        ];

        try {
            $pdo = Database::connection();
            switch ($role) {
                case 'student': $this->studentData($pdo, $page, $data); break;
                case 'organizer': $this->organizerData($pdo, $page, $data); break;
                case 'referee': $this->refereeData($pdo, $page, $data); break;
                case 'admin': $this->adminData($pdo, $page, $data); break;
            }
        } catch (RuntimeException) {
            error_log('Campus Clash dashboard data unavailable.');
            $data['error'] = 'Dashboard information is temporarily unavailable.';
        }

        View::render('pages/dashboard', $data);
    }

    private function studentData(\PDO $pdo, string $page, array &$data): void
    {
        $userId = (int) current_user()['id'];
        if ($page === 'dashboard') {
            $stmt = $pdo->prepare(
                'SELECT
                   (SELECT COUNT(*) FROM tournament_registrations r WHERE r.status IN ("pending","approved","waitlisted") AND (r.user_id = :user_events OR EXISTS (SELECT 1 FROM team_members tm WHERE tm.team_id = r.team_id AND tm.user_id = :user_event_member AND tm.removed_at IS NULL))) AS registrations,
                   (SELECT COUNT(DISTINCT t.id) FROM teams t JOIN team_members tm ON tm.team_id = t.id AND tm.removed_at IS NULL WHERE tm.user_id = :user_teams OR t.captain_user_id = :user_captain) AS teams,
                   (SELECT COUNT(*) FROM notifications WHERE user_id = :user_notifications AND is_read = 0) AS unread'
            );
            $stmt->execute(['user_events' => $userId, 'user_event_member' => $userId, 'user_teams' => $userId, 'user_captain' => $userId, 'user_notifications' => $userId]);
            $counts = $stmt->fetch() ?: [];
            $data['stats'] = [
                ['label' => 'Active registrations', 'value' => $counts['registrations'] ?? 0, 'icon' => 'bi-ticket-perforated'],
                ['label' => 'Active teams', 'value' => $counts['teams'] ?? 0, 'icon' => 'bi-people'],
                ['label' => 'Unread notifications', 'value' => $counts['unread'] ?? 0, 'icon' => 'bi-bell'],
            ];
            $data['columns'] = ['match' => 'Upcoming match', 'tournament' => 'Tournament', 'schedule' => 'Schedule', 'status' => 'Status'];
            $data['records'] = $this->studentMatches($pdo, $userId, ['scheduled', 'live'], 6);
            return;
        }
        if ($page === 'my-events') {
            $stmt = $pdo->prepare(
                'SELECT t.name AS tournament, s.name AS sport, r.registration_type AS entry,
                        r.status, r.payment_status, r.registered_at
                 FROM tournament_registrations r JOIN tournaments t ON t.id = r.tournament_id
                 JOIN sports s ON s.id = t.sport_id
                 WHERE r.user_id = :id OR EXISTS (SELECT 1 FROM team_members mine WHERE mine.team_id = r.team_id AND mine.user_id = :member_id AND mine.removed_at IS NULL)
                 ORDER BY r.registered_at DESC LIMIT 100'
            );
            $stmt->execute(['id' => $userId, 'member_id' => $userId]);
            $data['columns'] = ['tournament' => 'Tournament', 'sport' => 'Sport', 'entry' => 'Entry', 'status' => 'Registration', 'payment_status' => 'Payment', 'registered_at' => 'Submitted'];
            $data['records'] = $stmt->fetchAll();
            return;
        }
        if ($page === 'my-teams') {
            $stmt = $pdo->prepare(
                'SELECT t.id, t.name, s.name AS sport,
                        CASE WHEN t.captain_user_id = :captain_id THEN "Captain" ELSE "Member" END AS membership,
                        COUNT(tm.id) AS roster_size
                 FROM teams t JOIN sports s ON s.id = t.sport_id
                 JOIN team_members tm ON tm.team_id = t.id AND tm.removed_at IS NULL
                 WHERE t.status = "active" AND (t.captain_user_id = :captain_filter OR EXISTS (
                     SELECT 1 FROM team_members mine WHERE mine.team_id = t.id AND mine.user_id = :member_id AND mine.removed_at IS NULL
                 )) GROUP BY t.id, t.name, s.name, t.captain_user_id ORDER BY t.name'
            );
            $stmt->execute(['captain_id' => $userId, 'captain_filter' => $userId, 'member_id' => $userId]);
            $data['teams'] = $stmt->fetchAll();
            $invites = $pdo->prepare(
                'SELECT i.id, t.name AS team, s.name AS sport, u.name AS invited_by, i.expires_at
                 FROM team_invitations i JOIN teams t ON t.id = i.team_id
                 JOIN sports s ON s.id = t.sport_id JOIN users u ON u.id = i.invited_by
                 WHERE i.invited_user_id = :id AND i.status = "pending" AND i.expires_at > NOW()
                 ORDER BY i.created_at DESC'
            );
            $invites->execute(['id' => $userId]);
            $data['invitations'] = $invites->fetchAll();
            $data['sports'] = $pdo->query('SELECT id, name, category FROM sports WHERE is_active = 1 ORDER BY category, name')->fetchAll();
            return;
        }
        if ($page === 'my-matches') {
            $data['columns'] = ['match' => 'Match', 'tournament' => 'Tournament', 'schedule' => 'Schedule', 'score' => 'Verified score', 'status' => 'Status'];
            $data['records'] = $this->studentMatches($pdo, $userId, ['scheduled', 'live', 'awaiting_verification', 'completed'], 100);
            return;
        }
        if ($page === 'certificates') {
            $stmt = $pdo->prepare('SELECT certificate_number, certificate_type, tournament_id, issued_at FROM certificates WHERE user_id = :id ORDER BY issued_at DESC');
            $stmt->execute(['id' => $userId]);
            $data['columns'] = ['certificate_number' => 'Certificate', 'certificate_type' => 'Type', 'tournament_id' => 'Tournament ID', 'issued_at' => 'Issued'];
            $data['records'] = $stmt->fetchAll();
            return;
        }
        if ($page === 'notifications') {
            $stmt = $pdo->prepare('SELECT title, message, notification_type, is_read, created_at FROM notifications WHERE user_id = :id ORDER BY created_at DESC LIMIT 100');
            $stmt->execute(['id' => $userId]);
            $data['columns'] = ['title' => 'Notification', 'message' => 'Details', 'notification_type' => 'Type', 'is_read' => 'Read', 'created_at' => 'Date'];
            $data['records'] = $stmt->fetchAll();
            return;
        }
        if ($page === 'profile') {
            $stmt = $pdo->prepare(
                'SELECT u.name, u.email, sp.course, sp.branch, sp.academic_year, sp.city, sp.state,
                        c.id AS college_id, c.name AS college_name
                 FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.id
                 LEFT JOIN colleges c ON c.id = sp.college_id WHERE u.id = :id LIMIT 1'
            );
            $stmt->execute(['id' => $userId]);
            $data['profile'] = $stmt->fetch() ?: null;
            $data['colleges'] = $pdo->query('SELECT id, name FROM colleges WHERE verification_status = "verified" ORDER BY name')->fetchAll();
            return;
        }
        if ($page === 'settings') {
            $stmt = $pdo->prepare('SELECT name, email, status, email_verified_at, created_at FROM users WHERE id = :id');
            $stmt->execute(['id' => $userId]);
            $data['profile'] = $stmt->fetch() ?: null;
        }
    }

    private function studentMatches(\PDO $pdo, int $userId, array $statuses, int $limit): array
    {
        $quoted = implode(',', array_map(static fn (string $status): string => $pdo->quote($status), $statuses));
        $limit = max(1, min(100, $limit));
        $stmt = $pdo->prepare(
            "SELECT DISTINCT m.name AS `match`, t.name AS tournament,
                    m.scheduled_at AS schedule,
                    CASE WHEN mr.team_one_score IS NOT NULL THEN CONCAT(mr.team_one_score, ' : ', mr.team_two_score) ELSE 'Pending' END AS score,
                    m.status
             FROM matches m JOIN tournaments t ON t.id = m.tournament_id
             LEFT JOIN match_results mr ON mr.match_id = m.id AND mr.result_status = 'verified'
             WHERE m.status IN ({$quoted}) AND (
                 EXISTS (SELECT 1 FROM team_members tm WHERE tm.user_id = :member_id AND tm.removed_at IS NULL AND tm.team_id IN (m.team_one_id, m.team_two_id))
                 OR EXISTS (SELECT 1 FROM tournament_participants tp WHERE tp.user_id = :participant_id AND tp.tournament_id = m.tournament_id AND tp.is_active = 1)
             ) ORDER BY m.scheduled_at IS NULL, m.scheduled_at LIMIT {$limit}"
        );
        $stmt->execute(['member_id' => $userId, 'participant_id' => $userId]);
        return $stmt->fetchAll();
    }

    private function organizerData(\PDO $pdo, string $page, array &$data): void
    {
        $userId = (int) current_user()['id'];
        if ($page === 'dashboard') {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS tournaments,
                   (SELECT COUNT(*) FROM tournament_registrations r JOIN tournaments t ON t.id = r.tournament_id WHERE t.organizer_id = :org_reg) AS registrations,
                   (SELECT COUNT(*) FROM tournament_registrations r JOIN tournaments t ON t.id = r.tournament_id WHERE t.organizer_id = :org_pending AND r.status = "pending") AS pending,
                   (SELECT COUNT(*) FROM matches m JOIN tournaments t ON t.id = m.tournament_id WHERE t.organizer_id = :org_matches AND m.status = "completed") AS completed_matches
                 FROM tournaments WHERE organizer_id = :org_tournaments'
            );
            $stmt->execute(['org_reg' => $userId, 'org_pending' => $userId, 'org_matches' => $userId, 'org_tournaments' => $userId]);
            $counts = $stmt->fetch() ?: [];
            $data['stats'] = [
                ['label' => 'Tournaments', 'value' => $counts['tournaments'] ?? 0, 'icon' => 'bi-trophy'],
                ['label' => 'Registrations', 'value' => $counts['registrations'] ?? 0, 'icon' => 'bi-people'],
                ['label' => 'Pending applications', 'value' => $counts['pending'] ?? 0, 'icon' => 'bi-hourglass'],
                ['label' => 'Completed matches', 'value' => $counts['completed_matches'] ?? 0, 'icon' => 'bi-calendar-check'],
            ];
            $data['columns'] = ['name' => 'Tournament', 'sport' => 'Sport', 'status' => 'Status', 'start_date' => 'Starts', 'registrations' => 'Entries'];
            $data['records'] = $this->organizerTournaments($pdo, $userId, 6);
            return;
        }
        if (in_array($page, ['manage-tournaments', 'analytics', 'certificates'], true)) {
            $data['records'] = $this->organizerTournaments($pdo, $userId, 100);
            $data['columns'] = ['name' => 'Tournament', 'sport' => 'Sport', 'status' => 'Status', 'start_date' => 'Starts', 'registrations' => 'Entries'];
            return;
        }
        if (in_array($page, ['registrations', 'teams'], true)) {
            $stmt = $pdo->prepare(
                'SELECT r.id AS registration_id, t.name AS tournament, u.name AS submitted_by,
                        tm.name AS team, r.registration_type AS entry, r.status,
                        r.payment_status, r.fee_amount, r.registered_at
                 FROM tournament_registrations r JOIN tournaments t ON t.id = r.tournament_id
                 JOIN users u ON u.id = r.user_id LEFT JOIN teams tm ON tm.id = r.team_id
                 WHERE t.organizer_id = :id ORDER BY r.registered_at DESC LIMIT 200'
            );
            $stmt->execute(['id' => $userId]);
            $data['columns'] = ['tournament' => 'Tournament', 'submitted_by' => 'Captain / student', 'team' => 'Team', 'entry' => 'Entry', 'status' => 'Status', 'payment_status' => 'Payment', 'fee_amount' => 'Fee', 'registered_at' => 'Submitted'];
            $data['records'] = $stmt->fetchAll();
            return;
        }
        if (in_array($page, ['fixtures', 'results'], true)) {
            $where = $page === 'results' ? 'AND m.status IN ("awaiting_verification", "disputed", "completed")' : '';
            $stmt = $pdo->prepare(
                "SELECT m.id AS match_id, t.name AS tournament, m.round_name,
                        t1.name AS team_one, t2.name AS team_two, m.status,
                        m.scheduled_at, mr.team_one_score, mr.team_two_score, mr.result_status
                 FROM matches m JOIN tournaments t ON t.id = m.tournament_id
                 JOIN teams t1 ON t1.id = m.team_one_id JOIN teams t2 ON t2.id = m.team_two_id
                 LEFT JOIN match_results mr ON mr.match_id = m.id
                 WHERE t.organizer_id = :id {$where}
                 ORDER BY m.scheduled_at IS NULL, m.scheduled_at LIMIT 200"
            );
            $stmt->execute(['id' => $userId]);
            $data['columns'] = ['tournament' => 'Tournament', 'round_name' => 'Round', 'team_one' => 'Team one', 'team_two' => 'Team two', 'status' => 'Match', 'scheduled_at' => 'Schedule', 'team_one_score' => 'Score one', 'team_two_score' => 'Score two', 'result_status' => 'Result'];
            $data['records'] = $stmt->fetchAll();
            return;
        }
    }

    private function organizerTournaments(\PDO $pdo, int $userId, int $limit): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $pdo->prepare(
            "SELECT t.id AS tournament_id, t.name, s.name AS sport, t.status, t.start_date,
                    (SELECT COUNT(*) FROM tournament_registrations r WHERE r.tournament_id = t.id) AS registrations
             FROM tournaments t JOIN sports s ON s.id = t.sport_id
             WHERE t.organizer_id = :id ORDER BY t.created_at DESC LIMIT {$limit}"
        );
        $stmt->execute(['id' => $userId]);
        return $stmt->fetchAll();
    }

    private function refereeData(\PDO $pdo, string $page, array &$data): void
    {
        $userId = (int) current_user()['id'];
        if ($page === 'dashboard') {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS assigned,
                   SUM(CASE WHEN DATE(m.scheduled_at) = CURRENT_DATE() THEN 1 ELSE 0 END) AS today,
                   SUM(CASE WHEN m.status = "awaiting_verification" THEN 1 ELSE 0 END) AS awaiting
                 FROM referee_assignments ra JOIN matches m ON m.id = ra.match_id
                 WHERE ra.referee_user_id = :id AND ra.status IN ("assigned", "accepted")'
            );
            $stmt->execute(['id' => $userId]);
            $counts = $stmt->fetch() ?: [];
            $data['stats'] = [
                ['label' => 'Assigned matches', 'value' => $counts['assigned'] ?? 0, 'icon' => 'bi-calendar-event'],
                ['label' => "Today's schedule", 'value' => $counts['today'] ?? 0, 'icon' => 'bi-clock'],
                ['label' => 'Awaiting review', 'value' => $counts['awaiting'] ?? 0, 'icon' => 'bi-hourglass'],
            ];
        }
        if (in_array($page, ['dashboard', 'matches', 'submit-result', 'history'], true)) {
            $statusCondition = $page === 'history' ? 'AND m.status IN ("completed", "disputed", "awaiting_verification")' :
                ($page === 'submit-result' ? 'AND m.status IN ("scheduled", "live") AND mr.id IS NULL' : '');
            $stmt = $pdo->prepare(
                "SELECT m.id AS match_id, m.name AS `match`, t.name AS tournament,
                        m.round_name, t1.name AS team_one, t2.name AS team_two,
                        m.status, m.scheduled_at
                 FROM referee_assignments ra JOIN matches m ON m.id = ra.match_id
                 JOIN tournaments t ON t.id = m.tournament_id
                 JOIN teams t1 ON t1.id = m.team_one_id JOIN teams t2 ON t2.id = m.team_two_id
                 LEFT JOIN match_results mr ON mr.match_id = m.id
                 WHERE ra.referee_user_id = :id AND ra.status IN ('assigned', 'accepted') {$statusCondition}
                 ORDER BY m.scheduled_at IS NULL, m.scheduled_at LIMIT 100"
            );
            $stmt->execute(['id' => $userId]);
            $data['columns'] = ['match' => 'Match', 'tournament' => 'Tournament', 'round_name' => 'Round', 'team_one' => 'Team one', 'team_two' => 'Team two', 'status' => 'Status', 'scheduled_at' => 'Schedule'];
            $data['records'] = $stmt->fetchAll();
        }
    }

    private function adminData(\PDO $pdo, string $page, array &$data): void
    {
        if ($page === 'dashboard') {
            $data['stats'] = [
                ['label' => 'Students', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE r.name = "student"')->fetchColumn(), 'icon' => 'bi-people'],
                ['label' => 'Colleges', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM colleges')->fetchColumn(), 'icon' => 'bi-building'],
                ['label' => 'Tournaments', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM tournaments')->fetchColumn(), 'icon' => 'bi-trophy'],
                ['label' => 'Live matches', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM matches WHERE status = "live"')->fetchColumn(), 'icon' => 'bi-broadcast'],
            ];
            return;
        }
        $queries = [
            'users' => ['SELECT u.id, u.name, u.email, u.status, u.created_at FROM users u ORDER BY u.created_at DESC LIMIT 200', ['id' => 'ID', 'name' => 'Name', 'email' => 'Email', 'status' => 'Status', 'created_at' => 'Created']],
            'colleges' => ['SELECT id, name, city, state, verification_status FROM colleges ORDER BY name LIMIT 200', ['id' => 'ID', 'name' => 'College', 'city' => 'City', 'state' => 'State', 'verification_status' => 'Verification']],
            'organizers' => ['SELECT u.id, u.name, u.email, op.organization_name, op.verification_status FROM organizer_profiles op JOIN users u ON u.id = op.user_id ORDER BY op.created_at DESC LIMIT 200', ['id' => 'ID', 'name' => 'Contact', 'email' => 'Email', 'organization_name' => 'Organization', 'verification_status' => 'Verification']],
            'tournaments' => ['SELECT t.id, t.name, s.name AS sport, u.name AS organizer, t.status, t.start_date FROM tournaments t JOIN sports s ON s.id = t.sport_id JOIN users u ON u.id = t.organizer_id ORDER BY t.created_at DESC LIMIT 200', ['id' => 'ID', 'name' => 'Tournament', 'sport' => 'Sport', 'organizer' => 'Organizer', 'status' => 'Status', 'start_date' => 'Starts']],
            'sports' => ['SELECT id, name, category, slug, is_active FROM sports ORDER BY category, name', ['id' => 'ID', 'name' => 'Sport', 'category' => 'Category', 'slug' => 'Slug', 'is_active' => 'Active']],
            'reports' => ['SELECT id, reporter_user_id, target_type, target_id, reason, status, created_at FROM reports ORDER BY created_at DESC LIMIT 200', ['id' => 'ID', 'reporter_user_id' => 'Reporter ID', 'target_type' => 'Target type', 'target_id' => 'Target ID', 'reason' => 'Reason', 'status' => 'Status', 'created_at' => 'Created']],
            'announcements' => ['SELECT id, title, audience, published_at, expires_at FROM announcements ORDER BY created_at DESC LIMIT 200', ['id' => 'ID', 'title' => 'Title', 'audience' => 'Audience', 'published_at' => 'Published', 'expires_at' => 'Expires']],
            'settings' => ['SELECT setting_key, setting_value, is_public, updated_at FROM settings ORDER BY setting_key', ['setting_key' => 'Setting', 'setting_value' => 'Value', 'is_public' => 'Public', 'updated_at' => 'Updated']],
            'audit-logs' => ['SELECT id, user_id, action, entity_type, entity_id, ip_address, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 200', ['id' => 'ID', 'user_id' => 'User', 'action' => 'Action', 'entity_type' => 'Entity', 'entity_id' => 'Record', 'ip_address' => 'IP', 'created_at' => 'Time']],
        ];
        if (!isset($queries[$page])) return;
        [$sql, $data['columns']] = $queries[$page];
        $data['records'] = $pdo->query($sql)->fetchAll();
    }
}
