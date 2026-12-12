# Campus Clash database

## Setup

1. Create the `campus_clash` database and restricted runtime user using the steps in `DEPLOYMENT.md`.
2. Import `schema.sql` with a database administrator account. This creates the named database and 40 InnoDB tables in foreign-key dependency order.
3. Import `seed.sql` for reference roles, 17 sport/esport categories, and public settings. It intentionally creates no tournaments, registrations, users, or match scores.
4. Configure the application's `.env` with the restricted runtime user's credentials.

```sh
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

`migrations/001_init.sql` is the versioned initial schema snapshot for a database selected in advance. Apply later migration files in lexical order using a migration account. Keep schema snapshots aligned with the migration history; do not run both the baseline migration and `schema.sql` on the same empty database.

## Table inventory

The initial schema contains the 40 requested entities: users, roles, user_roles, student_profiles, organizer_profiles, referee_profiles, password_resets, email_verifications, login_attempts, colleges, college_verifications, sports, tournaments, tournament_rules, tournament_categories, tournament_registrations, tournament_participants, tournament_documents, teams, team_members, team_invitations, tournament_groups, tournament_group_teams, matches, match_results, match_events, tournament_standings, tournament_brackets, referee_assignments, player_statistics, player_achievements, certificates, notifications, saved_tournaments, reports, announcements, audit_logs, settings, email_logs, and file_uploads.

## Relationship diagram

```mermaid
erDiagram
  USERS ||--o{ USER_ROLES : has
  ROLES ||--o{ USER_ROLES : assigns
  USERS ||--o| STUDENT_PROFILES : has
  USERS ||--o| ORGANIZER_PROFILES : has
  USERS ||--o| REFEREE_PROFILES : has
  COLLEGES ||--o{ STUDENT_PROFILES : enrolls
  COLLEGES ||--o{ ORGANIZER_PROFILES : verifies
  USERS ||--o{ COLLEGE_VERIFICATIONS : requests
  COLLEGES ||--o{ COLLEGE_VERIFICATIONS : tracks
  USERS ||--o{ COLLEGE_VERIFICATIONS : reviews
  USERS ||--o{ PASSWORD_RESETS : requests
  USERS ||--o{ EMAIL_VERIFICATIONS : verifies
  USERS ||--o{ TOURNAMENTS : organizes
  SPORTS ||--o{ TOURNAMENTS : classifies
  TOURNAMENTS ||--o{ TOURNAMENT_RULES : defines
  TOURNAMENTS ||--o{ TOURNAMENT_CATEGORIES : offers
  TOURNAMENTS ||--o{ TOURNAMENT_REGISTRATIONS : receives
  USERS ||--o{ TOURNAMENT_REGISTRATIONS : submits
  TEAMS ||--o{ TOURNAMENT_REGISTRATIONS : enters
  TOURNAMENT_REGISTRATIONS ||--o{ TOURNAMENT_PARTICIPANTS : includes
  USERS ||--o{ TOURNAMENT_PARTICIPANTS : competes
  TEAMS ||--o{ TOURNAMENT_PARTICIPANTS : competes
  TOURNAMENTS ||--o{ TOURNAMENT_PARTICIPANTS : accepts
  TOURNAMENTS ||--o{ TOURNAMENT_DOCUMENTS : stores
  USERS ||--o{ TOURNAMENT_DOCUMENTS : uploads
  USERS ||--o{ TEAMS : captains
  SPORTS ||--o{ TEAMS : classifies
  TEAMS ||--o{ TEAM_MEMBERS : contains
  USERS ||--o{ TEAM_MEMBERS : joins
  TEAMS ||--o{ TEAM_INVITATIONS : invites
  USERS ||--o{ TEAM_INVITATIONS : receives
  USERS ||--o{ TEAM_INVITATIONS : sends
  TOURNAMENTS ||--o{ TOURNAMENT_GROUPS : divides
  TOURNAMENT_GROUPS ||--o{ TOURNAMENT_GROUP_TEAMS : contains
  TOURNAMENT_PARTICIPANTS ||--o{ TOURNAMENT_GROUP_TEAMS : assigned
  TOURNAMENTS ||--o{ MATCHES : schedules
  TOURNAMENT_GROUPS ||--o{ MATCHES : groups
  TEAMS ||--o{ MATCHES : plays
  MATCHES ||--o| MATCH_RESULTS : records
  USERS ||--o{ MATCH_RESULTS : submits
  USERS ||--o{ MATCH_RESULTS : verifies
  MATCHES ||--o{ MATCH_EVENTS : logs
  USERS ||--o{ MATCH_EVENTS : records
  TOURNAMENTS ||--o{ TOURNAMENT_STANDINGS : ranks
  TEAMS ||--o{ TOURNAMENT_STANDINGS : earns
  TOURNAMENTS ||--o{ TOURNAMENT_BRACKETS : brackets
  MATCHES ||--o{ TOURNAMENT_BRACKETS : occupies
  MATCHES ||--o{ REFEREE_ASSIGNMENTS : assigns
  USERS ||--o{ REFEREE_ASSIGNMENTS : officiates
  USERS ||--o{ PLAYER_STATISTICS : records
  SPORTS ||--o{ PLAYER_STATISTICS : classifies
  TOURNAMENTS ||--o{ PLAYER_STATISTICS : measures
  USERS ||--o{ PLAYER_ACHIEVEMENTS : earns
  TOURNAMENTS ||--o{ PLAYER_ACHIEVEMENTS : awards
  USERS ||--o{ CERTIFICATES : receives
  TOURNAMENTS ||--o{ CERTIFICATES : issues
  USERS ||--o{ NOTIFICATIONS : receives
  USERS ||--o{ SAVED_TOURNAMENTS : saves
  TOURNAMENTS ||--o{ SAVED_TOURNAMENTS : saved
  USERS ||--o{ REPORTS : submits
  USERS ||--o{ REPORTS : resolves
  USERS ||--o{ ANNOUNCEMENTS : authors
  USERS ||--o{ AUDIT_LOGS : performs
  USERS ||--o{ FILE_UPLOADS : owns
```

`settings` and `email_logs` are standalone platform records. Audit log entity references are polymorphic and intentionally recorded as `(entity_type, entity_id)` instead of a foreign key to every possible table.

## Integrity and lifecycle notes

- Authentication stores password hashes only. Reset and verification links are represented by SHA-256 token hashes.
- Registration identity is a stored generated key, unique while a registration is pending, approved, or waitlisted. Cancelled or rejected entries can be resubmitted. A check constraint requires team registrations to reference a team and individual registrations not to.
- A generated active membership key prevents a user from being an active member of the same team twice while preserving removed membership history.
- MySQL `CHECK` constraints reject negative scores and matches with the same team in both slots. The result service must also verify that the winner is one of the two match participants, and must lock and update the result, score event history, standings, and bracket progression in one transaction.
- Table-level constraints cannot enforce cross-tournament eligibility, roster limits, college verification, or role authorization; application services must validate these rules inside transactions.
- Production event data and rankings must come from organizer-submitted and verified records. Seed categories are reference data, not sample tournaments or fabricated results.
