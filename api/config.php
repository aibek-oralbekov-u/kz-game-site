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
