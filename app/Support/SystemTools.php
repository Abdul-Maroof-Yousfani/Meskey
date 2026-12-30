<?php

namespace App\Support;

use App\Services\Backup\BackupSettings;
use Illuminate\Support\Facades\Hash;

/**
 * Developer tools in Profile Settings: Database Backup and Migrate Specific.
 * Each needs its permission, and both open only after the tools password is entered
 * (config/tools.php). The unlock lives in the session for a set number of minutes.
 */
class SystemTools
{
    private const SESSION_KEY = 'system_tools_unlocked_until';

    public static function canBackup(): bool
    {
        return BackupSettings::canView();
    }

    public static function canMigrate(): bool
    {
        return canAccess('migrate-specific');
    }

    /** The Profile Settings tab shows only to users with at least one of the tools. */
    public static function canSeeAny(): bool
    {
        return self::canBackup() || self::canMigrate();
    }

    public static function hasPassword(): bool
    {
        return filled(config('tools.password_hash'));
    }

    public static function checkPassword(?string $password): bool
    {
        $hash = (string) config('tools.password_hash');

        return $hash !== '' && filled($password) && Hash::check($password, $hash);
    }

    public static function isUnlocked(): bool
    {
        return (int) session(self::SESSION_KEY, 0) > now()->timestamp;
    }

    /** Unix time the unlock ends, 0 when locked. */
    public static function unlockedUntil(): int
    {
        return self::isUnlocked() ? (int) session(self::SESSION_KEY) : 0;
    }

    public static function unlock(): void
    {
        session()->put(self::SESSION_KEY, now()->addMinutes(max(config('tools.unlock_minutes'), 1))->timestamp);
    }

    public static function lock(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
