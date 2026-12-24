<?php
declare(strict_types=1);

const KZ_REGISTRATION_ENABLED = true;
define('KZ_DATA_DIR', dirname(__DIR__, 2) . '/kz-data');
const KZ_DB_PATH = KZ_DATA_DIR . '/game.sqlite';
$kzOrigin = getenv('KZ_ORIGIN');
define('KZ_ORIGIN', $kzOrigin === false ? 'https://kz.neobridge.kz'
    : (preg_match('~^https://(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::[0-9]{1,5})?$~D', $kzOrigin)
        && filter_var($kzOrigin, FILTER_VALIDATE_URL) !== false ? $kzOrigin : ''));
unset($kzOrigin);
const KZ_IP_REQUESTS_PER_MINUTE = 300;
const KZ_NEW_DEVICES_PER_HOUR = 200;
const KZ_NEW_PLAYERS_PER_HOUR = 200;
const KZ_NEW_DEVICES_PER_IP_HOUR = 10;
const KZ_NEW_PLAYERS_PER_IP_HOUR = 10;
const KZ_PLAYER_EVENTS_PER_DAY = 2000;
const KZ_SESSION_EVENTS = 1000;
const KZ_MAX_PLAYERS = 10000;
const KZ_MAX_DB_MB = 50;
const KZ_RETENTION_EVENTS_DAYS = null;
const KZ_RETENTION_INACTIVE_DAYS = null;
// KZ-128: nick accounts. Sizes and limits: docs/KZ-123-server.md, «Учётки по нику».
const KZ_NICK_ACCOUNTS_ENABLED = false;
// Attempts, taken nicks included; the three daily limits below count created accounts only.
const KZ_NEW_NICKS_PER_IP_HOUR = 40;
const KZ_NEW_NICKS_PER_DEVICE_DAY = 5;
const KZ_NEW_NICKS_PER_IP_DAY = 40;
const KZ_NEW_NICKS_PER_DAY = 100;
// An account without a single saved progress is removed after this many days; one with progress never is.
const KZ_NICK_EMPTY_DAYS = 7;
// All of them at KZ_NICK_SAVE_KB fit into KZ_NICK_DB_MB; change the three together (calculation in the docs).
const KZ_MAX_NICK_ACCOUNTS = 380;
// A save after compression, as it is kept in the database.
const KZ_NICK_SAVE_KB = 96;
// Also the limit for unpacking a stored save: after lowering it, larger saves would answer 500.
const KZ_NICK_BODY_KB = 512;
// Nick accounts stop growing the database here; the rest of KZ_MAX_DB_MB is kept for registration and events.
const KZ_NICK_DB_MB = 40;
