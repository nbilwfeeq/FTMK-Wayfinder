
<?php

final class SettingsService
{
    private PDO $pdo;

    public const DEFAULTS = [
        'system_name' =>
            'FTMK Campus Navigation and Facility Locator System',

        'system_acronym' => 'FCNFLS',
        'default_language' => 'en',
        'default_theme' => 'light',
        'analytics_mode' => 'demo',
        'timezone' => 'Asia/Kuala_Lumpur',
        'maintenance_mode' => '0',
        'allow_registration' => '1'
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================
    // GET ALL SYSTEM SETTINGS
    // ==========================================

    public function getAll(): array
    {
        $statement = $this->pdo->query(
            'SELECT setting_key, setting_value
             FROM system_settings'
        );

        $settings = self::DEFAULTS;

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {

            $key = $row['setting_key'];

            if (
                array_key_exists($key, $settings)
                && $row['setting_value'] !== null
            ) {
                $settings[$key] = (string) $row['setting_value'];
            }
        }

        return $settings;
    }

    // ==========================================
    // LAST UPDATED
    // ==========================================

    public function getLastUpdated(): ?string
    {
        $statement = $this->pdo->query(
            'SELECT MAX(updated_at)
             FROM system_settings'
        );

        $value = $statement->fetchColumn();

        return $value ? (string) $value : null;
    }

    // ==========================================
    // VALIDATE SETTINGS
    // ==========================================

    public function validate(array $input): array
    {
        $errors = [];
        $data = [];

        foreach (self::DEFAULTS as $key => $default) {

            if (
                $key === 'analytics_mode'
                || $key === 'timezone'
            ) {
                continue;
            }

            if (
                !isset($input[$key])
                || !is_string($input[$key])
            ) {
                $errors[] = 'invalid_settings';
                continue;
            }

            $data[$key] = trim($input[$key]);
        }

        if (
            empty($data['system_name'])
            || mb_strlen($data['system_name']) > 150
        ) {
            $errors[] = 'invalid_name';
        }

        if (
            !preg_match(
                '/^[A-Z0-9-]{2,20}$/D',
                $data['system_acronym'] ?? ''
            )
        ) {
            $errors[] = 'invalid_acronym';
        }

        if (
            !in_array(
                $data['default_language'] ?? '',
                ['en', 'ms'],
                true
            )
        ) {
            $errors[] = 'invalid_language';
        }

        if (
            !in_array(
                $data['default_theme'] ?? '',
                ['light', 'dark', 'system'],
                true
            )
        ) {
            $errors[] = 'invalid_theme';
        }

        foreach ([
            'maintenance_mode',
            'allow_registration'
        ] as $key) {

            if (
                !in_array(
                    $data[$key] ?? '',
                    ['0', '1'],
                    true
                )
            ) {
                $errors[] = 'invalid_settings';
            }
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'data' => $data
        ];
    }

    // ==========================================
    // UPDATE SYSTEM SETTINGS
    // ==========================================

    public function update(
        array $input,
        ?int $userId = null
    ): array {

        $validation = $this->validate($input);

        if ($validation['errors']) {
            throw new InvalidArgumentException(
                'Invalid system settings.'
            );
        }

        $data = $validation['data'];

        $this->pdo->beginTransaction();

        try {

            $statement = $this->pdo->query(
                'SELECT setting_key, setting_value
                 FROM system_settings
                 ORDER BY setting_key
                 FOR UPDATE'
            );

            $current = $statement->fetchAll(
                PDO::FETCH_KEY_PAIR
            );

            $update = $this->pdo->prepare(
                'INSERT INTO system_settings (
                    setting_key,
                    setting_value,
                    updated_by
                ) VALUES (
                    :setting_key,
                    :setting_value,
                    :updated_by
                )
                ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value),
                    updated_by = VALUES(updated_by),
                    updated_at = CURRENT_TIMESTAMP'
            );

            $changes = [];

            foreach ($data as $key => $value) {

                $oldValue = $current[$key] ?? null;

                if (
                    $oldValue !== null
                    && (string) $oldValue === $value
                ) {
                    continue;
                }

                $update->execute([
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'updated_by' => $userId
                ]);

                $changes[] = [
                    'key' => $key,
                    'old' => $oldValue,
                    'new' => $value
                ];
            }

            // ==================================
            // ACTIVITY LOG
            // ==================================

            if ($changes) {

                $log = $this->pdo->prepare(
                    'INSERT INTO admin_activity_logs (
                        user_id,
                        action,
                        module,
                        description
                    ) VALUES (
                        :user_id,
                        :action,
                        :module,
                        :description
                    )'
                );

                foreach ($changes as $change) {

                    $description = sprintf(
                        'Updated system setting "%s" from "%s" to "%s".',
                        $change['key'],
                        $change['old'] ?? 'Not configured',
                        $change['new']
                    );

                    $log->execute([
                        'user_id' => $userId,
                        'action' => 'UPDATE',
                        'module' => 'settings',
                        'description' => $description
                    ]);
                }
            }

            $this->pdo->commit();

            return $changes;

        } catch (Throwable $exception) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
