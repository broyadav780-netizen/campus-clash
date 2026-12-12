<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class RegistrationReviewService
{
    public static function review(int $registrationId, int $organizerId, string $decision, string $note = ''): void
    {
        if ($registrationId < 1 || !in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Choose a valid registration decision.');
        }
        if (strlen($note) > 2000) {
            throw new InvalidArgumentException('Review notes must be no more than 2,000 characters.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare(
                'SELECT r.id, r.tournament_id, r.user_id, r.team_id, r.registration_type,
                        r.status, t.organizer_id, op.verification_status
                 FROM tournament_registrations r JOIN tournaments t ON t.id = r.tournament_id
                 JOIN organizer_profiles op ON op.user_id = t.organizer_id
                 WHERE r.id = :id FOR UPDATE'
            );
            $query->execute(['id' => $registrationId]);
            $record = $query->fetch();
            if (!$record || (int) $record['organizer_id'] !== $organizerId || $record['verification_status'] !== 'verified') {
                throw new RuntimeException('You cannot review this registration.');
            }
            if ($record['status'] !== 'pending') {
                throw new RuntimeException('This registration has already been reviewed.');
            }

            if ($decision === 'approved') {
                $participant = $pdo->prepare(
                    'INSERT INTO tournament_participants (tournament_id, registration_id, user_id, team_id)
                     VALUES (:tournament_id, :registration_id, :user_id, :team_id)'
                );
                $participant->execute([
                    'tournament_id' => $record['tournament_id'],
                    'registration_id' => $record['id'],
                    'user_id' => $record['registration_type'] === 'individual' ? $record['user_id'] : null,
                    'team_id' => $record['registration_type'] === 'team' ? $record['team_id'] : null,
                ]);
            }

            $update = $pdo->prepare(
                'UPDATE tournament_registrations
                 SET status = :status, review_note = :review_note, reviewed_at = NOW()
                 WHERE id = :id AND status = "pending"'
            );
            $update->execute(['status' => $decision, 'review_note' => trim($note) ?: null, 'id' => $registrationId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('This registration changed before the review could be saved.');
            }

            $message = $decision === 'approved'
                ? 'Your tournament registration has been approved.'
                : 'Your tournament registration was not approved.';
            if ($record['registration_type'] === 'individual') {
                $notify = $pdo->prepare(
                    'INSERT INTO notifications (user_id, title, message, notification_type)
                     VALUES (:user_id, :title, :message, "registration_review")'
                );
                $notify->execute(['user_id' => $record['user_id'], 'title' => 'Registration update', 'message' => $message]);
            } else {
                $notify = $pdo->prepare(
                    'INSERT INTO notifications (user_id, title, message, notification_type)
                     SELECT tm.user_id, :title, :message, "registration_review"
                     FROM team_members tm WHERE tm.team_id = :team_id AND tm.removed_at IS NULL'
                );
                $notify->execute(['title' => 'Team registration update', 'message' => $message, 'team_id' => $record['team_id']]);
            }

            $audit = $pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values)
                 VALUES (:user_id, :action, "tournament_registration", :entity_id, :new_values)'
            );
            $audit->execute([
                'user_id' => $organizerId,
                'action' => 'registration_' . $decision,
                'entity_id' => $registrationId,
                'new_values' => json_encode(['status' => $decision, 'review_note' => trim($note)], JSON_THROW_ON_ERROR),
            ]);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
