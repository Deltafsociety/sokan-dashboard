-- Sokan Dash schema. All statements are idempotent so bootstrap can run them
-- on every request cheaply (SQLite parses these fast, and they no-op if the
-- tables already exist).

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'member',  -- 'member' | 'admin'
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS announcements (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    title      TEXT    NOT NULL,
    body       TEXT    NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS help_requests (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    requester_id INTEGER NOT NULL REFERENCES users(id),
    title        TEXT    NOT NULL,
    description  TEXT    NOT NULL,
    status       TEXT    NOT NULL DEFAULT 'open',  -- open | claimed | fulfilled | cancelled
    helper_id    INTEGER REFERENCES users(id),
    created_at   TEXT    NOT NULL DEFAULT (datetime('now')),
    fulfilled_at TEXT
);

-- Append-only XP ledger. A user's total XP is SUM(amount) over their rows.
CREATE TABLE IF NOT EXISTS xp_events (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    request_id INTEGER REFERENCES help_requests(id),
    amount     INTEGER NOT NULL,
    reason     TEXT    NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS special_activities (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    creator_id INTEGER NOT NULL REFERENCES users(id),
    kind       TEXT    NOT NULL,  -- tea | lunch | game | custom
    title      TEXT    NOT NULL,
    message    TEXT    NOT NULL DEFAULT '',
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- One row per user per activity: the fan-out that in-app polling reads.
CREATE TABLE IF NOT EXISTS notifications (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id),
    activity_id INTEGER NOT NULL REFERENCES special_activities(id),
    response    TEXT    NOT NULL DEFAULT 'pending',  -- pending | accepted | declined
    seen        INTEGER NOT NULL DEFAULT 0,          -- 0 = not yet popped, 1 = popped
    created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- Key/value app settings (e.g. editable XP reward amounts). Additive — never
-- touches existing user data.
CREATE TABLE IF NOT EXISTS settings (
    key   TEXT PRIMARY KEY,
    value TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_notifications_user   ON notifications(user_id, seen);
CREATE INDEX IF NOT EXISTS idx_xp_user              ON xp_events(user_id);
CREATE INDEX IF NOT EXISTS idx_requests_status      ON help_requests(status);
CREATE INDEX IF NOT EXISTS idx_announcements_time   ON announcements(created_at);

-- ==================================================================
-- Community features: chatroom, marketplace, reactions, and polls.
-- All additive — existing tables and data are untouched.
-- ==================================================================

-- Single global chatroom. Messages are read by id > last-seen (polling).
CREATE TABLE IF NOT EXISTS chat_messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    body       TEXT    NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- Marketplace: a member advertises what they can do + an optional price range.
CREATE TABLE IF NOT EXISTS marketplace_listings (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER NOT NULL REFERENCES users(id),
    title         TEXT    NOT NULL,
    description   TEXT    NOT NULL,             -- what they can do / portfolio blurb
    portfolio_url TEXT    NOT NULL DEFAULT '',
    price_min     INTEGER,                      -- price range, whole units, nullable
    price_max     INTEGER,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- Polymorphic like/dislike. One row per user per target; UNIQUE lets us toggle.
CREATE TABLE IF NOT EXISTS reactions (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id),
    target_type TEXT    NOT NULL,               -- 'listing' | 'announcement'
    target_id   INTEGER NOT NULL,
    value       INTEGER NOT NULL,               -- 1 = like, -1 = dislike
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE(user_id, target_type, target_id)
);

-- Vote section: polls with fixed options; one vote per user per poll.
CREATE TABLE IF NOT EXISTS polls (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id),
    question   TEXT    NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE TABLE IF NOT EXISTS poll_options (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    poll_id INTEGER NOT NULL REFERENCES polls(id),
    label   TEXT    NOT NULL
);
CREATE TABLE IF NOT EXISTS poll_votes (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    poll_id    INTEGER NOT NULL REFERENCES polls(id),
    option_id  INTEGER NOT NULL REFERENCES poll_options(id),
    user_id    INTEGER NOT NULL REFERENCES users(id),
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE(poll_id, user_id)                    -- one vote per poll per user
);

CREATE INDEX IF NOT EXISTS idx_chat_id          ON chat_messages(id);
CREATE INDEX IF NOT EXISTS idx_reactions_target ON reactions(target_type, target_id);
CREATE INDEX IF NOT EXISTS idx_poll_options     ON poll_options(poll_id);
CREATE INDEX IF NOT EXISTS idx_poll_votes_poll  ON poll_votes(poll_id);
CREATE INDEX IF NOT EXISTS idx_listings_time    ON marketplace_listings(created_at);
