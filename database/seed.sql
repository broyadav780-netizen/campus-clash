USE campus_clash;

-- Development reference data only. No live tournament entries or scores are seeded.

INSERT INTO roles (name, description) VALUES
  ('student', 'Student participant'),
  ('organizer', 'Tournament organizer'),
  ('referee', 'Authorized match referee'),
  ('admin', 'Platform administrator')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO sports (name, slug, category, description) VALUES
  ('Cricket', 'cricket', 'sports', 'College cricket tournaments'),
  ('Football', 'football', 'sports', 'College football tournaments'),
  ('Basketball', 'basketball', 'sports', 'College basketball tournaments'),
  ('Volleyball', 'volleyball', 'sports', 'College volleyball tournaments'),
  ('Badminton', 'badminton', 'sports', 'College badminton tournaments'),
  ('Table Tennis', 'table-tennis', 'sports', 'College table tennis tournaments'),
  ('Chess', 'chess', 'sports', 'College chess tournaments'),
  ('Athletics', 'athletics', 'sports', 'College athletics events'),
  ('Kabaddi', 'kabaddi', 'sports', 'College kabaddi tournaments'),
  ('Tennis', 'tennis', 'sports', 'College tennis tournaments'),
  ('Hockey', 'hockey', 'sports', 'College hockey tournaments'),
  ('Other sports', 'other-sports', 'sports', 'Other approved college sports'),
  ('BGMI', 'bgmi', 'esports', 'BGMI campus competitions'),
  ('Valorant', 'valorant', 'esports', 'Valorant campus competitions'),
  ('FIFA / EA SPORTS FC', 'fifa', 'esports', 'Football esports competitions'),
  ('Chess esports', 'chess-esports', 'esports', 'Approved online chess competitions'),
  ('Other approved esports', 'other-esports', 'esports', 'Other approved esports competitions')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO settings (setting_key, setting_value, is_public) VALUES
  ('site_name', 'Campus Clash', 1),
  ('timezone', 'Asia/Kolkata', 1),
  ('ranking_rule', 'Verified participation and finishing position points', 1)
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

