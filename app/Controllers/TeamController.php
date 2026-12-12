<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use InvalidArgumentException;
use RuntimeException;

final class TeamController
{
    public function create(): void
    {
        require_role('student');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $name = trim((string) ($_POST['name'] ?? ''));
            $sportId = (int) ($_POST['sport_id'] ?? 0);
            if ($name === '' || $sportId <= 0) {
                throw new InvalidArgumentException('Enter a team name and sport.');
            }
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) .
                '-' . substr(bin2hex(random_bytes(4)), 0, 8);
            $pdo = Database::connection();
            $pdo->beginTransaction();
            $sport = $pdo->prepare('SELECT id FROM sports WHERE id = :id AND is_active = 1');
            $sport->execute(['id' => $sportId]);
            if (!$sport->fetchColumn()) {
                throw new InvalidArgumentException('Choose an active sport or esports category.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO teams (captain_user_id, sport_id, name, slug, description)
                 VALUES (:captain_user_id, :sport_id, :name, :slug, :description)'
            );
            $insert->execute([
                'captain_user_id' => current_user()['id'],
                'sport_id' => $sportId,
                'name' => $name,
                'slug' => $slug,
                'description' => trim((string) ($_POST['description'] ?? '')),
            ]);
            $teamId = (int) $pdo->lastInsertId();
            $member = $pdo->prepare(
                'INSERT INTO team_members (team_id, user_id, role)
                 VALUES (:team_id, :user_id, "captain")'
            );
            $member->execute(['team_id' => $teamId, 'user_id' => current_user()['id']]);
            $pdo->commit();
            flash('success', 'Team created.');
            redirect('/student/my-teams');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', $exception->getMessage());
            redirect('/student/my-teams');
        }
    }

    public function invite(): void
    {
        require_role('student');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        try {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if ($teamId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter a valid team and email.');
            }
            $pdo = Database::connection();
            $owner = $pdo->prepare(
                'SELECT id FROM teams WHERE id = :team_id AND captain_user_id = :user_id'
            );
            $owner->execute(['team_id' => $teamId, 'user_id' => current_user()['id']]);
            if (!$owner->fetch()) {
                throw new RuntimeException('Only the captain can invite members.');
            }
            $user = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $user->execute(['email' => $email]);
            $invited = $user->fetch();
            if (!$invited) {
                throw new InvalidArgumentException('The invited student does not have an account.');
            }
            if ((int) $invited['id'] === (int) current_user()['id']) {
                throw new InvalidArgumentException('You are already the team captain.');
            }
            $studentRole = $pdo->prepare('SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id JOIN users u ON u.id = ur.user_id WHERE ur.user_id = :id AND r.name = "student" AND u.status = "active" LIMIT 1');
            $studentRole->execute(['id' => $invited['id']]);
            if (!$studentRole->fetchColumn()) {
                throw new InvalidArgumentException('Invitations can be sent to active student accounts only.');
            }
            $member = $pdo->prepare('SELECT 1 FROM team_members WHERE team_id = :team_id AND user_id = :user_id AND removed_at IS NULL LIMIT 1');
            $member->execute(['team_id' => $teamId, 'user_id' => $invited['id']]);
            if ($member->fetchColumn()) {
                throw new InvalidArgumentException('This student is already on the team.');
            }
            $pdo->prepare('UPDATE team_invitations SET status = "cancelled", responded_at = NOW() WHERE team_id = :team_id AND invited_user_id = :user_id AND status = "pending" AND expires_at <= NOW()')
                ->execute(['team_id' => $teamId, 'user_id' => $invited['id']]);
            $insert = $pdo->prepare(
                'INSERT INTO team_invitations
                 (team_id, invited_user_id, invited_by, expires_at)
                 VALUES (:team_id, :invited_user_id, :invited_by,
                         DATE_ADD(NOW(), INTERVAL 7 DAY))'
            );
            $insert->execute([
                'team_id' => $teamId,
                'invited_user_id' => $invited['id'],
                'invited_by' => current_user()['id'],
            ]);
            flash('success', 'Invitation created.');
            redirect('/student/my-teams');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            flash('error', $exception->getMessage());
            redirect('/student/my-teams');
        }
    }

    public function respond(): void
    {
        require_role('student');
        if (!verify_csrf()) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
        $invitationId = (int) ($_POST['invitation_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['accepted', 'rejected'], true)) {
            flash('error', 'Invalid invitation response.');
            redirect('/student/my-teams');
        }
        try {
            $pdo = Database::connection();
            $pdo->beginTransaction();
            $invitation = $pdo->prepare(
                'SELECT id, team_id FROM team_invitations
                 WHERE id = :id AND invited_user_id = :user_id
                   AND status = "pending" AND expires_at > NOW()
                 FOR UPDATE'
            );
            $invitation->execute([
                'id' => $invitationId,
                'user_id' => current_user()['id'],
            ]);
            $record = $invitation->fetch();
            if (!$record) {
                throw new InvalidArgumentException('Invitation is invalid or expired.');
            }
            if ($status === 'accepted') {
                $existingMember = $pdo->prepare('SELECT 1 FROM team_members WHERE team_id = :team_id AND user_id = :user_id AND removed_at IS NULL LIMIT 1');
                $existingMember->execute(['team_id' => $record['team_id'], 'user_id' => current_user()['id']]);
                if ($existingMember->fetchColumn()) {
                    throw new InvalidArgumentException('You are already an active member of this team.');
                }
            }
            $update = $pdo->prepare(
                'UPDATE team_invitations SET status = :status, responded_at = NOW()
                 WHERE id = :id'
            );
            $update->execute(['status' => $status, 'id' => $invitationId]);
            if ($status === 'accepted') {
                $member = $pdo->prepare(
                    'INSERT INTO team_members (team_id, user_id, role)
                     VALUES (:team_id, :user_id, "member")'
                );
                $member->execute([
                    'team_id' => $record['team_id'],
                    'user_id' => current_user()['id'],
                ]);
            }
            $pdo->commit();
            flash('success', 'Invitation updated.');
            redirect('/student/my-teams');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', $exception->getMessage());
            redirect('/student/my-teams');
        }
    }
}

