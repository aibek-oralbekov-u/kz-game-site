<?php
declare(strict_types=1);

final class KzVoiceReportSite
{
    private const ORIGIN = 'https://kz.neobridge.kz';

    public static function origin(): ?string
    {
        $configured = getenv('KZ_REPORT_ORIGIN');
        if (is_string($configured) && $configured !== '') return $configured;
        self::loadSite();
        return defined('KZ_ORIGIN') && KZ_ORIGIN === self::ORIGIN ? self::ORIGIN : null;
    }

    public static function enabled(?string $origin): bool
    {
        $flag = getenv('KZ_REPORTS_ENABLED');
        return $origin !== null && ($flag === '1' || $flag === false && $origin === self::ORIGIN);
    }

    public static function directory(): string
    {
        $configured = getenv('KZ_REPORT_DATA_DIR');
        if (is_string($configured) && $configured !== '') return $configured;
        self::loadSite();
        if (!defined('KZ_DATA_DIR') || !defined('KZ_ORIGIN') || KZ_ORIGIN !== self::ORIGIN) {
            throw new RuntimeException('Report storage is unavailable');
        }
        $directory = KZ_DATA_DIR . '/voice-reports';
        if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
            throw new RuntimeException('Report storage is unavailable');
        }
        if (is_link($directory)) throw new RuntimeException('Report storage is unavailable');
        return $directory;
    }

    private static function loadSite(): void
    {
        $config = __DIR__ . '/config.php';
        if (is_file($config)) require_once $config;
    }
}
