<?php

declare(strict_types=1);

/**
 * DFMS shared helper functions.
 *
 * These are intentionally thin wrappers around the service layer so views can
 * stay free of business logic. Every helper is idempotently declared so that a
 * duplicate autoload cannot cause a fatal error.
 */

if (! function_exists('dfms_service')) {
    /**
     * Resolve a DFMS service from the CI4 service container.
     *
     * @return mixed
     */
    function dfms_service(string $name)
    {
        return service($name);
    }
}

if (! function_exists('dfms_user')) {
    /**
     * Current authenticated user row, or null.
     *
     * @return array<string, mixed>|null
     */
    function dfms_user(): ?array
    {
        return service('authService')->user();
    }
}

if (! function_exists('dfms_farm_id')) {
    /**
     * Active (and server-verified) farm id, or null.
     */
    function dfms_farm_id(): ?int
    {
        return service('farmContext')->farmId();
    }
}

if (! function_exists('dfms_farm')) {
    /**
     * Active farm row, or null.
     *
     * @return array<string, mixed>|null
     */
    function dfms_farm(): ?array
    {
        return service('farmContext')->farm();
    }
}

if (! function_exists('dfms_can')) {
    /**
     * Permission check used by navigation and views.
     *
     * Direct URL access is always re-checked by PermissionFilter / controllers,
     * so hiding a menu item is never the only authorization control.
     */
    function dfms_can(string $permission): bool
    {
        return service('permissionService')->can($permission);
    }
}

if (! function_exists('dfms_money')) {
    /**
     * Locale-aware money formatting using the active farm's currency.
     */
    function dfms_money(float|string|int|null $amount, ?string $currency = null): string
    {
        $amount = $amount === null ? 0.0 : (float) $amount;
        $currency = strtoupper((string) ($currency ?? (dfms_farm()['currency'] ?? 'INR')));

        // Plain UTF-8 symbols: callers pass the result through esc(), which
        // would turn an HTML entity such as &#8377; into visible text.
        $symbol = \Config\Regional::symbol($currency);

        return ($amount < 0 ? '-' : '') . $symbol . number_format(abs($amount), 2);
    }
}

if (! function_exists('dfms_qty')) {
    /**
     * Locale-aware quantity formatting (three decimal places for measures).
     */
    function dfms_qty(float|string|int|null $quantity): string
    {
        $quantity = $quantity === null ? 0.0 : (float) $quantity;

        return number_format($quantity, 3);
    }
}

if (! function_exists('dfms_date')) {
    /**
     * Render a stored UTC timestamp/date in the configured farm timezone.
     */
    function dfms_date(?string $value, string $format = 'd M Y'): string
    {
        if (empty($value)) {
            return '-';
        }

        try {
            $timezone = dfms_farm()['timezone'] ?? 'Asia/Kolkata';
            $date     = new DateTime($value, new DateTimeZone('UTC'));

            return $date->setTimezone(new DateTimeZone($timezone))->format($format);
        } catch (Throwable) {
            return esc($value);
        }
    }
}

if (! function_exists('dfms_status')) {
    /**
     * Consistent status badge markup.
     */
    function dfms_status(?string $status): string
    {
        $status = $status ?? 'unknown';
        $map    = [
            'active' => 'success', 'posted' => 'success', 'paid' => 'success',
            'approved' => 'primary', 'closed' => 'secondary', 'completed' => 'success',
            'draft' => 'warning', 'pending' => 'warning', 'due' => 'warning',
            'inactive' => 'secondary', 'void' => 'dark', 'cancelled' => 'dark',
            'rejected' => 'danger', 'overdue' => 'danger', 'dead' => 'danger',
            'sold' => 'info', 'archived' => 'light', 'reversed' => 'dark',
        ];
        $color = $map[strtolower($status)] ?? 'secondary';

        return '<span class="badge text-bg-' . $color . '">' . esc(ucfirst($status)) . '</span>';
    }
}

if (! function_exists('dfms_alert')) {
    /**
     * Read and clear a flash message: ['type' => ..., 'message' => ...].
     *
     * @return array{type: string, message: string}|null
     */
    function dfms_alert(): ?array
    {
        $session = service('session');

        if (! $session->has('dfms_flash')) {
            return null;
        }

        $flash = $session->get('dfms_flash');
        $session->remove('dfms_flash');

        return is_array($flash) ? $flash : null;
    }
}

if (! function_exists('dfms_flash')) {
    /**
     * Queue a flash message for the next request.
     */
    function dfms_flash(string $message, string $type = 'success'): void
    {
        service('session')->set('dfms_flash', ['type' => $type, 'message' => $message]);
    }
}

if (! function_exists('dfms_setting')) {
    /**
     * Read a farm-scoped setting with a default.
     *
     * @return mixed
     */
    function dfms_setting(string $key, mixed $default = null, ?int $farmId = null)
    {
        return service('farmContext')->setting($key, $default, $farmId);
    }
}

if (! function_exists('dfms_system_setting')) {
    /**
     * Read an installation-wide value from system_settings (cached per request).
     * Pass $forget = true after writing a value so the next read is fresh.
     */
    function dfms_system_setting(string $key, ?string $default = null, bool $forget = false): ?string
    {
        static $cache = [];

        if ($forget) {
            unset($cache[$key]);

            return null;
        }

        if (! array_key_exists($key, $cache)) {
            try {
                $row = db_connect()->table('system_settings')->select('setting_value')
                    ->where('setting_key', $key)->get()->getRowArray();
                $cache[$key] = $row === null ? null : (string) ($row['setting_value'] ?? '');
            } catch (\Throwable $e) {
                log_message('error', 'System setting read failed: {message}', ['message' => $e->getMessage()]);

                return $default;
            }
        }

        return $cache[$key] ?? $default;
    }
}

if (! function_exists('dfms_registration_enabled')) {
    /**
     * Whether the public "Create account" (self-registration) flow is open.
     * Defaults to enabled when the setting has never been saved.
     */
    function dfms_registration_enabled(): bool
    {
        return dfms_system_setting('allow_registration', '1') === '1';
    }
}

if (! function_exists('dfms_csrf')) {
    /**
     * CSRF token meta helper for AJAX clients.
     */
    function dfms_csrf(): string
    {
        $token = csrf_token();
        $name  = csrf_token_name() ?: 'csrf_token';

        return '<meta name="csrf-token" content="' . esc($token, 'attr') . '" data-csrf-name="' . esc($name, 'attr') . '">';
    }
}
