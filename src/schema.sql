CREATE TABLE rooms (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    slug     TEXT NOT NULL UNIQUE,
    name     TEXT NOT NULL,
    verb     TEXT NOT NULL,
    tagline  TEXT NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE works (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    slug      TEXT NOT NULL UNIQUE,
    room_id   INTEGER NOT NULL REFERENCES rooms(id) ON DELETE CASCADE,
    title     TEXT NOT NULL,
    year      INTEGER NOT NULL CHECK (year BETWEEN 2006 AND 2046),
    inventor  TEXT NOT NULL,
    summary   TEXT NOT NULL,
    story     TEXT NOT NULL,
    kind      TEXT NOT NULL CHECK (kind IN ('invention','découverte','aventure')),
    curio     INTEGER NOT NULL DEFAULT 0,
    views     INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX works_year ON works(year);

CREATE TABLE quiz (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    work_id  INTEGER REFERENCES works(id) ON DELETE CASCADE,
    question TEXT NOT NULL,
    a TEXT NOT NULL, b TEXT NOT NULL, c TEXT NOT NULL,
    answer   TEXT NOT NULL CHECK (answer IN ('a','b','c'))
);

CREATE TABLE guestbook (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    author     TEXT NOT NULL,
    message    TEXT NOT NULL,
    era        TEXT NOT NULL DEFAULT '2026',
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE curators (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    login TEXT NOT NULL UNIQUE,
    hash  TEXT NOT NULL
);
