# Campus Clash database

The application uses MySQL 8+ with InnoDB, UTF-8MB4, prepared statements and transactions.

## Setup

1. Create a database user with restricted permissions.
2. Import `schema.sql`.
3. Import `seed.sql`.
4. Configure `.env` with the database credentials.

```sh
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

## Relationship overview

```mermaid
erDiagram
  USERS ||--o{ USER_ROLES : has
  ROLES ||--o{ USER_ROLES : assigns
  USERS ||--o| STUDENT_PROFILES : has
  USERS ||--o| ORGANIZER_PROFILES : has
  USERS ||--o| REFEREE_PROFILES : has
  COLLEGES ||--o{ STUDENT_PROFILES : contains
  USERS ||--o{ TOURNAMENTS : organizes
  SPORTS ||--o{ TOURNAMENTS : categorizes
  TOURNAMENTS ||--o{ TOURNAMENT_REGISTRATIONS : receives
  TOURNAMENT_REGISTRATIONS ||--o{ TOURNAMENT_PARTICIPANTS : creates
  TEAMS ||--o{ TEAM_MEMBERS : contains
  USERS ||--o{ TEAM_MEMBERS : joins
  TOURNAMENTS ||--o{ MATCHES : schedules
  TEAMS ||--o{ MATCHES : competes
  MATCHES ||--o| MATCH_RESULTS : has
  MATCHES ||--o{ MATCH_EVENTS : records
  TOURNAMENTS ||--o{ TOURNAMENT_STANDINGS : ranks
  USERS ||--o{ REFEREE_ASSIGNMENTS : assigned
  MATCHES ||--o{ REFEREE_ASSIGNMENTS : uses
```

## Important constraints

- `users.email` is unique.
- Password reset and email verification tokens are stored only as SHA-256 hashes.
- Tournament, team and match records use restrictive foreign keys to prevent accidental deletion.
- Match result submissions must be wrapped in transactions and followed by standings/progression updates.
- `schema.sql` is the authoritative schema. Migration files are applied in numeric order.

