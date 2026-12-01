<?php

namespace App\Services\Backup;

use App\Models\Acl\Company;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Backup settings, kept in the "settings" table under the group "backup".
 * The backup is of the whole database, so only one company holds them.
 * Secrets are encrypted with APP_KEY.
 */
class BackupSettings
{
    public const GROUP = 'backup';

    public const DEFAULTS = [
        'backup_enabled' => '0',
        'backup_time' => '02:00',
        'backup_keep_daily' => '30',
        'backup_keep_weekly' => '8',
        'backup_folder' => '/backups',
        'backup_notify_email' => '',
        'dropbox_app_key' => '',
    ];

    /** Automatic backups and the highest keep limit that can be set. All three always run; null = never deleted. */
    public const TYPES = ['daily' => 30, 'weekly' => 52, 'monthly' => null];

    public const SECRETS = ['dropbox_app_secret', 'dropbox_refresh_token', 'backup_zip_password'];

    /** Set by the system: schedule slots before this time are not run. */
    private const ACTIVE_FROM = 'backup_active_from';

    private array $values = [];
    private ?int $ownerId = null;

    public function __construct()
    {
        $this->reload();
    }

    public function reload(): void
    {
        // withoutCache: the scheduler and the website may use different cache stores
        $rows = Setting::withoutCache()
            ->where('settable_type', (new Company)->getMorphClass())
            ->where('group', self::GROUP)
            ->orderBy('settable_id')
            ->get();

        $this->ownerId = $rows->first()?->settable_id;
        $this->values = $rows->where('settable_id', $this->ownerId)->pluck('value', 'key')->all();
    }

    /** Only one company holds the settings; before the first save any company can. */
    public function belongsTo(Company $company): bool
    {
        return $this->ownerId === null || (int) $this->ownerId === (int) $company->id;
    }

    /** Download, connect and backup on the Database Backup page. */
    public static function canManage(): bool
    {
        return canAccess('manage-database-backup');
    }

    /** See the page and the list. */
    public static function canView(): bool
    {
        return self::canManage() || canAccess('view-database-backup');
    }

    /** True when the row is listed in the company settings (the system's own row never is). */
    public static function isVisible(?string $group, ?string $key): bool
    {
        return !self::isReserved($group, $key)
            || in_array(strtoupper((string) $key), self::keys(), true);
    }

    public static function isReservedKey(?string $key): bool
    {
        $key = strtolower(trim((string) $key));

        return in_array($key, self::SECRETS, true)
            || array_key_exists($key, self::DEFAULTS)
            || $key === self::ACTIVE_FROM;
    }

    public static function isReserved(?string $group, ?string $key): bool
    {
        return strtolower(trim((string) $group)) === self::GROUP || self::isReservedKey($key);
    }

    public function get(string $key): string
    {
        return (string) ($this->values[$key] ?? self::DEFAULTS[$key] ?? '');
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== '';
    }

    public function secret(string $key): string
    {
        if (!$this->has($key)) {
            return '';
        }

        try {
            return Crypt::decryptString($this->values[$key]);
        } catch (\Throwable $e) {
            throw new \RuntimeException("The saved {$key} cannot be read (APP_KEY has changed). Please enter it again.");
        }
    }

    public function enabled(): bool
    {
        return $this->get('backup_enabled') === '1';
    }

    /** How many backups of this type stay in Dropbox, null = all. Manual ones follow the daily limit, counted separately. */
    public function keep(string $type): ?int
    {
        if (!array_key_exists($type, self::TYPES)) {
            $type = 'daily';
        }
        if (self::TYPES[$type] === null) {
            return null;
        }

        return min(self::TYPES[$type], max(1, (int) $this->get("backup_keep_{$type}")));
    }

    public function folder(): string
    {
        $folder = trim($this->get('backup_folder'), '/ ');

        return $folder === '' ? '' : '/' . $folder;
    }

    /** Names of the values that are still missing before a backup can run. */
    public function missing(): array
    {
        return array_values(array_filter(
            ['dropbox_app_key', 'dropbox_app_secret', 'dropbox_refresh_token', 'backup_zip_password'],
            fn ($key) => !$this->has($key)
        ));
    }

    /** Keys people can add to the group, in upper case. */
    public static function keys(): array
    {
        return array_map('strtoupper', array_merge(array_keys(self::DEFAULTS), self::SECRETS));
    }

    public static function isSecret(?string $key): bool
    {
        return in_array(strtolower(trim((string) $key)), self::SECRETS, true);
    }

    /**
     * Rows of the "backup" group as typed in the company settings => validated values.
     * Keys may be in any case; keys that were not sent keep their saved value.
     *
     * @throws ValidationException
     */
    public function fromRows(array $rows): array
    {
        $data = [];
        foreach ($rows as $row) {
            $key = strtolower(trim((string) ($row['key'] ?? '')));
            $name = strtoupper($key);

            if (strtolower(trim((string) ($row['group'] ?? ''))) !== self::GROUP) {
                throw ValidationException::withMessages([$key => "{$name} must be added in the Backup group."]);
            }
            if (!in_array($name, self::keys(), true)) {
                throw ValidationException::withMessages([$key => "{$name} is not a backup setting. Allowed keys: " . implode(', ', self::keys())]);
            }
            if (array_key_exists($key, $data)) {
                throw ValidationException::withMessages([$key => "{$name} is added more than once."]);
            }
            $data[$key] = $this->normalize($key, trim((string) ($row['value'] ?? '')));
        }

        $saved = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $saved[$key] = $this->get($key);
        }

        return array_intersect_key($this->validate(array_merge($saved, $data)), $data);
    }

    private function normalize(string $key, string $value): string
    {
        $lower = strtolower($value);

        return match ($key) {
            'backup_enabled' => ['true' => '1', 'yes' => '1', 'on' => '1', 'false' => '0', 'no' => '0', 'off' => '0'][$lower] ?? $value,
            'backup_time' => preg_match('/^\d:\d\d$/', $value) ? '0' . $value : $value,
            default => $value,
        };
    }

    /** @throws ValidationException */
    public function validate(array $input): array
    {
        $validator = Validator::make($input, [
            'backup_enabled' => 'required|in:0,1',
            'backup_time' => 'required|date_format:H:i',
            'backup_keep_daily' => 'required|integer|between:1,' . self::TYPES['daily'],
            'backup_keep_weekly' => 'required|integer|between:1,' . self::TYPES['weekly'],
            'backup_folder' => ['nullable', 'string', 'max:150', 'regex:#^[A-Za-z0-9 _/-]*$#'],
            'backup_notify_email' => 'nullable|email',
            'dropbox_app_key' => 'nullable|string|max:100',
            'dropbox_app_secret' => 'nullable|string|max:255',
            'dropbox_refresh_token' => 'nullable|string|max:500',
            'backup_zip_password' => 'nullable|string|min:12|max:100',
        ], [
            'backup_enabled.in' => 'BACKUP_ENABLED must be True or False.',
            'backup_time.date_format' => 'BACKUP_TIME must be in 24 hour format, e.g. 02:00 or 14:30.',
            'backup_keep_daily.*' => 'BACKUP_KEEP_DAILY must be a number from 1 to ' . self::TYPES['daily'] . '.',
            'backup_keep_weekly.*' => 'BACKUP_KEEP_WEEKLY must be a number from 1 to ' . self::TYPES['weekly'] . '.',
            'backup_folder.regex' => 'Dropbox folder may only contain letters, numbers, spaces, - _ and /.',
            'backup_zip_password.min' => 'ZIP password must be at least 12 characters.',
        ]);

        $validator->after(function ($validator) use ($input) {
            if (($input['backup_enabled'] ?? '0') !== '1') {
                return;
            }
            foreach (['dropbox_app_key', 'dropbox_app_secret', 'dropbox_refresh_token', 'backup_zip_password'] as $key) {
                $isSecret = in_array($key, self::SECRETS, true);
                // an empty secret keeps the saved one
                if (empty($input[$key]) && !($isSecret && $this->has($key))) {
                    $validator->errors()->add($key, strtoupper($key) . ' is required to enable the automatic backup.');
                }
            }
        });

        return $validator->validate();
    }

    public function save(Company $company, array $data): void
    {
        $before = $this->scheduleFingerprint();

        foreach (array_keys(self::DEFAULTS) as $key) {
            if (array_key_exists($key, $data)) {
                $this->put($company, $key, (string) $data[$key]);
            }
        }
        foreach (self::SECRETS as $key) {
            if (!empty($data[$key])) {
                $this->put($company, $key, Crypt::encryptString($data[$key]));
            }
        }

        $this->reload();

        // a new or changed schedule starts from now, it does not run slots that have already passed
        if ($before !== $this->scheduleFingerprint() || !$this->has(self::ACTIVE_FROM)) {
            $this->put($company, self::ACTIVE_FROM, now()->format('Y-m-d H:i:s'));
            $this->reload();
        }
    }

    public function saveRefreshToken(string $token): void
    {
        if (!$this->ownerId) {
            throw new \RuntimeException('Save the backup settings first.');
        }
        $this->put(Company::findOrFail($this->ownerId), 'dropbox_refresh_token', Crypt::encryptString($token));
        $this->reload();
    }

    /** Without a token no backup can run, so the automatic backup is turned off as well. */
    public function disconnect(): void
    {
        if (!$this->ownerId) {
            return;
        }
        $company = Company::findOrFail($this->ownerId);
        $this->put($company, 'backup_enabled', '0');
        $this->put($company, 'dropbox_refresh_token', '');
        $this->reload();
    }

    /**
     * Slot that should have run by now, null when there is none.
     * Daily: every day at backup_time. Weekly (from Monday) and monthly: the first time the daily slot comes in
     * a new week / month, so they are not lost when the server or Dropbox was down on that day.
     */
    public function lastDue(Carbon $now, string $type = 'daily'): ?Carbon
    {
        if (!$this->enabled()) {
            return null;
        }

        [$hour, $minute] = array_map('intval', explode(':', $this->get('backup_time')));
        $slot = $now->copy()->setTime($hour, $minute);
        if ($slot->gt($now)) {
            $slot->subDay();
        }

        $from = $this->get(self::ACTIVE_FROM);
        if ($from !== '' && $slot->lt(Carbon::parse($from))) {
            return null;
        }

        return match ($type) {
            'weekly' => $slot->startOfWeek(Carbon::MONDAY),
            'monthly' => $slot->startOfMonth(),
            default => $slot,
        };
    }

    private function scheduleFingerprint(): string
    {
        return implode('|', array_map(
            fn ($key) => $this->get($key),
            ['backup_enabled', 'backup_time']
        ));
    }

    private function put(Company $company, string $key, string $value): void
    {
        $company->settings()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => $key === 'backup_enabled' ? 'boolean' : 'string', 'group' => self::GROUP]);
    }
}
