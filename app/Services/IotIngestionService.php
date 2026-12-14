<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use Throwable;

/**
 * Authenticated IoT reading ingestion.
 *
 * A device is identified by its registered code and secret; the farm is always
 * derived from the device record, never from the payload. Readings are
 * validated (metric allowlist, unit, bounds, timestamp drift), de-duplicated on
 * device + metric + timestamp, then evaluated against the farm's configured
 * thresholds. Threshold breaches open an alert and notify the farm; readings
 * back inside range resolve the open alert.
 */
class IotIngestionService
{
    protected BaseConnection $db;
    protected NotificationService $notifications;

    /**
     * Allowlisted metrics with their expected unit and physical bounds.
     * Farm settings may override any entry under `iot.metrics`.
     *
     * @var array<string, array{unit: string, min: float, max: float}>
     */
    public const METRICS = [
        'temperature_c'       => ['unit' => 'C', 'min' => 0.0, 'max' => 60.0],
        'barn_temperature_c'  => ['unit' => 'C', 'min' => -20.0, 'max' => 60.0],
        'milk_temperature_c'  => ['unit' => 'C', 'min' => 0.0, 'max' => 50.0],
        'humidity_pct'        => ['unit' => '%', 'min' => 0.0, 'max' => 100.0],
        'ammonia_ppm'         => ['unit' => 'ppm', 'min' => 0.0, 'max' => 500.0],
        'co2_ppm'             => ['unit' => 'ppm', 'min' => 0.0, 'max' => 10000.0],
        'ph'                  => ['unit' => 'pH', 'min' => 0.0, 'max' => 14.0],
        'conductivity_ms_cm'  => ['unit' => 'mS/cm', 'min' => 0.0, 'max' => 100.0],
        'somatic_cell_count'  => ['unit' => 'cells/mL', 'min' => 0.0, 'max' => 10000000.0],
        'milk_flow_lpm'       => ['unit' => 'L/min', 'min' => 0.0, 'max' => 50.0],
        'water_flow_lpm'      => ['unit' => 'L/min', 'min' => 0.0, 'max' => 500.0],
        'rumination_min'      => ['unit' => 'min', 'min' => 0.0, 'max' => 1440.0],
        'activity_index'      => ['unit' => 'index', 'min' => 0.0, 'max' => 1000.0],
        'weight_kg'           => ['unit' => 'kg', 'min' => 0.0, 'max' => 2000.0],
        'feed_weight_kg'      => ['unit' => 'kg', 'min' => 0.0, 'max' => 1000.0],
        'battery_pct'         => ['unit' => '%', 'min' => 0.0, 'max' => 100.0],
    ];

    /**
     * Default alert thresholds. A warning crosses `low`/`high`, a critical
     * alert crosses `critical_low`/`critical_high`. Metrics without an entry
     * still use their physical bounds but never raise a threshold alert.
     *
     * @var array<string, array<string, float>>
     */
    public const THRESHOLDS = [
        'temperature_c'      => ['low' => 36.0, 'high' => 39.5, 'critical_low' => 35.0, 'critical_high' => 41.0],
        'barn_temperature_c' => ['low' => 5.0, 'high' => 30.0, 'critical_low' => 0.0, 'critical_high' => 35.0],
        'milk_temperature_c' => ['high' => 8.0, 'critical_high' => 12.0],
        'humidity_pct'       => ['high' => 85.0, 'critical_high' => 95.0],
        'ammonia_ppm'        => ['high' => 25.0, 'critical_high' => 50.0],
        'co2_ppm'            => ['high' => 3000.0, 'critical_high' => 5000.0],
        'ph'                 => ['low' => 6.5, 'high' => 7.5, 'critical_low' => 6.0, 'critical_high' => 8.0],
        'conductivity_ms_cm' => ['high' => 6.0, 'critical_high' => 8.0],
        'somatic_cell_count' => ['high' => 200000.0, 'critical_high' => 500000.0],
        'milk_flow_lpm'      => ['high' => 10.0, 'critical_high' => 15.0],
        'rumination_min'     => ['low' => 300.0, 'critical_low' => 200.0],
        'activity_index'     => ['low' => 100.0, 'critical_low' => 50.0],
        'battery_pct'        => ['low' => 20.0, 'critical_low' => 10.0],
    ];

    public function __construct(?BaseConnection $db = null, ?NotificationService $notifications = null)
    {
        $this->db            = $db ?? Database::connect();
        $this->notifications = $notifications ?? service('notificationService');
    }

    /**
     * Validate and persist one reading.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     *
     * @throws IotIngestionException
     */
    public function ingest(array $input, string $headerCode = '', string $headerSecret = ''): array
    {
        $deviceCode = trim((string) ($input['device_code'] ?? $headerCode));
        $secret     = (string) ($input['secret'] ?? $headerSecret);
        $metric     = strtolower(trim((string) ($input['metric'] ?? '')));
        $rawValue   = $input['value'] ?? null;

        $errors = [];

        if ($deviceCode === '') {
            $errors['device_code'] = lang('DFMS.common.required');
        }

        if ($secret === '') {
            $errors['secret'] = lang('DFMS.common.required');
        }

        if ($metric === '') {
            $errors['metric'] = lang('DFMS.common.required');
        } elseif (! is_string($rawValue) && ! is_int($rawValue) && ! is_float($rawValue)) {
            $errors['value'] = lang('DFMS.common.required');
        } elseif (! is_numeric($rawValue)) {
            $errors['value'] = lang('DFMS.iot.error.numeric');
        }

        if ($errors !== []) {
            throw new IotIngestionException(lang('DFMS.message.validation_failed'), 422, $errors);
        }

        $maxBytes = 8192;

        if (strlen((string) json_encode($input, JSON_INVALID_UTF8_SUBSTITUTE)) > $maxBytes) {
            throw new IotIngestionException(lang('DFMS.iot.error.too_large'), 413, ['payload' => lang('DFMS.iot.error.too_large')]);
        }

        $device = $this->authenticate($deviceCode, $secret);
        $farmId = (int) $device['farm_id'];

        // Reload settings now that the authoritative farm is known.
        $settings = $this->settings($farmId);
        $maxBytes = (int) ($settings['max_payload_bytes'] ?? 8192);

        if (strlen((string) json_encode($input, JSON_INVALID_UTF8_SUBSTITUTE)) > $maxBytes) {
            throw new IotIngestionException(lang('DFMS.iot.error.too_large'), 413, ['payload' => lang('DFMS.iot.error.too_large')]);
        }

        $metrics  = $this->metricDefinitions($settings);

        if (! isset($metrics[$metric])) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.metric', [$metric]),
                422,
                ['metric' => lang('DFMS.iot.error.metric', [$metric])],
            );
        }

        $definition = $metrics[$metric];
        $value      = (float) $rawValue;

        if ($value < (float) $definition['min'] || $value > (float) $definition['max']) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.bounds', [$metric, (string) $definition['min'], (string) $definition['max']]),
                422,
                ['value' => lang('DFMS.iot.error.bounds', [$metric, (string) $definition['min'], (string) $definition['max']])],
            );
        }

        $unit = $this->normalizeUnit((string) ($input['unit'] ?? $definition['unit']));

        if ($unit !== $this->normalizeUnit((string) $definition['unit'])) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.unit', [$metric, (string) $definition['unit']]),
                422,
                ['unit' => lang('DFMS.iot.error.unit', [$metric, (string) $definition['unit']])],
            );
        }

        $animalId = isset($input['animal_id']) && (int) $input['animal_id'] > 0 ? (int) $input['animal_id'] : null;

        if ($animalId !== null && ! $this->animalBelongsTo($farmId, $animalId)) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.animal'),
                422,
                ['animal_id' => lang('DFMS.iot.error.animal')],
            );
        }

        $recordedAt = $this->recordedAt($input['recorded_at'] ?? null, $settings);
        $now        = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            // Serialise ingestion for this device so duplicate retries cannot
            // create two alerts or two rows for the same timestamp.
            $this->db->query('SELECT id FROM iot_devices WHERE id = ? FOR UPDATE', [(int) $device['id']]);

            $existing = $this->db->table('iot_readings')
                ->where('farm_id', $farmId)
                ->where('device_id', (int) $device['id'])
                ->where('metric', $metric)
                ->where('recorded_at', $recordedAt)
                ->get()->getRowArray();

            if ($existing !== null) {
                $this->db->table('iot_devices')->where('id', (int) $device['id'])->update([
                    'last_seen_at' => $now,
                    'updated_at'   => $now,
                ]);

                $this->db->transCommit();

                return [
                    'reading_id'  => (int) $existing['id'],
                    'device_id'   => (int) $device['id'],
                    'farm_id'     => $farmId,
                    'metric'      => $metric,
                    'value'       => (float) $existing['value'],
                    'unit'        => (string) $existing['unit'],
                    'recorded_at' => (string) $existing['recorded_at'],
                    'duplicate'   => true,
                    'alert'       => null,
                ];
            }

            $this->db->table('iot_readings')->insert([
                'farm_id'      => $farmId,
                'device_id'    => (int) $device['id'],
                'animal_id'    => $animalId,
                'metric'       => $metric,
                'value'        => $value,
                'unit'         => (string) $definition['unit'],
                'recorded_at'  => $recordedAt,
                'received_at'  => $now,
                'payload_json' => (string) json_encode($input, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            ]);

            $readingId = (int) $this->db->insertID();

            $this->db->table('iot_devices')->where('id', (int) $device['id'])->update([
                'last_seen_at' => $now,
                'updated_at'   => $now,
            ]);

            $alert = $this->evaluate($farmId, (int) $device['id'], $animalId, $metric, $value, $settings, $now);

            service('auditService')->log('ingest', 'iot_readings', $readingId, null, [
                'device_code' => (string) $device['device_code'],
                'metric'      => $metric,
                'value'       => $value,
                'recorded_at' => $recordedAt,
                'alert'       => $alert['status'] ?? null,
            ], $farmId, null);

            $this->db->transCommit();

            return [
                'reading_id'  => $readingId,
                'device_id'   => (int) $device['id'],
                'farm_id'     => $farmId,
                'metric'      => $metric,
                'value'       => $value,
                'unit'        => (string) $definition['unit'],
                'recorded_at' => $recordedAt,
                'duplicate'   => false,
                'alert'       => $alert,
            ];
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws IotIngestionException
     */
    private function authenticate(string $deviceCode, string $secret): array
    {
        $devices = $this->db->table('iot_devices')
            ->where('device_code', $deviceCode)
            ->where('status', 'active')
            ->get()->getResultArray();

        foreach ($devices as $device) {
            if (password_verify($secret, (string) $device['secret_hash'])) {
                return $device;
            }
        }

        throw new IotIngestionException(lang('DFMS.unauthorized'), 401);
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, array{unit: string, min: float, max: float}>
     */
    private function metricDefinitions(array $settings): array
    {
        $definitions = self::METRICS;
        $overrides   = $settings['metrics'] ?? [];

        if (is_array($overrides)) {
            foreach ($overrides as $metric => $definition) {
                if (! is_array($definition)) {
                    continue;
                }

                $base = $definitions[$metric] ?? ['unit' => (string) ($definition['unit'] ?? ''), 'min' => 0.0, 'max' => PHP_FLOAT_MAX];

                $definitions[$metric] = [
                    'unit' => (string) ($definition['unit'] ?? $base['unit']),
                    'min'  => (float) ($definition['min'] ?? $base['min']),
                    'max'  => (float) ($definition['max'] ?? $base['max']),
                ];
            }
        }

        return $definitions;
    }

    /**
     * Compare a reading against the configured thresholds, opening,
     * escalating or resolving the matching alert.
     *
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>|null
     */
    private function evaluate(
        int $farmId,
        int $deviceId,
        ?int $animalId,
        string $metric,
        float $value,
        array $settings,
        string $now,
    ): ?array {
        $thresholds = self::THRESHOLDS;

        if (isset($settings['thresholds'][$metric]) && is_array($settings['thresholds'][$metric])) {
            $thresholds[$metric] = array_map('floatval', $settings['thresholds'][$metric]);
        }

        $limit = $thresholds[$metric] ?? null;
        $direction = null;
        $severity  = null;
        $boundary  = null;

        if ($limit !== null) {
            if (isset($limit['critical_high']) && $value >= $limit['critical_high']) {
                [$direction, $severity, $boundary] = ['high', 'critical', $limit['critical_high']];
            } elseif (isset($limit['critical_low']) && $value <= $limit['critical_low']) {
                [$direction, $severity, $boundary] = ['low', 'critical', $limit['critical_low']];
            } elseif (isset($limit['high']) && $value >= $limit['high']) {
                [$direction, $severity, $boundary] = ['high', 'warning', $limit['high']];
            } elseif (isset($limit['low']) && $value <= $limit['low']) {
                [$direction, $severity, $boundary] = ['low', 'warning', $limit['low']];
            }
        }

        $alertType = $metric . '_high';
        $alertType = $direction === 'low' ? $metric . '_low' : $alertType;

        $builder = $this->db->table('iot_alerts')
            ->where('farm_id', $farmId)
            ->where('device_id', $deviceId)
            ->where('animal_id', $animalId)
            ->where('alert_type', $alertType)
            ->where('resolved_at', null);

        $open = $builder->orderBy('id', 'DESC')->get()->getRowArray();

        if ($direction === null) {
            // Back inside range: resolve any open threshold alert for this metric.
            $this->db->table('iot_alerts')
                ->where('farm_id', $farmId)
                ->where('device_id', $deviceId)
                ->where('animal_id', $animalId)
                ->like('alert_type', $metric . '_', 'after')
                ->where('resolved_at', null)
                ->update([
                    'resolved_at' => $now,
                    'status'      => 'resolved',
                    'updated_at'  => $now,
                ]);

            return null;
        }

        $message = lang('DFMS.iot.alert_message', [$metric, $this->format($value), $direction, $this->format((float) $boundary)]);

        if ($open !== null) {
            // Keep one open alert per condition; only raise severity in place.
            if ($severity === 'critical' && $open['severity'] !== 'critical') {
                $this->db->table('iot_alerts')->where('id', (int) $open['id'])->update([
                    'severity'   => 'critical',
                    'message'    => $message,
                    'updated_at' => $now,
                ]);
                $this->notifications->notify($farmId, null, 'iot_alert', lang('DFMS.iot.alert_title'), $message, [
                    'alert_id'   => (int) $open['id'],
                    'device_id'  => $deviceId,
                    'animal_id'  => $animalId,
                    'metric'     => $metric,
                    'value'      => $value,
                    'severity'   => 'critical',
                ]);
            }

            return ['id' => (int) $open['id'], 'type' => $alertType, 'severity' => $severity, 'status' => 'open'];
        }

        $this->db->table('iot_alerts')->insert([
            'farm_id'      => $farmId,
            'device_id'    => $deviceId,
            'animal_id'    => $animalId,
            'alert_type'   => $alertType,
            'severity'     => $severity,
            'message'      => $message,
            'triggered_at' => $now,
            'resolved_at'  => null,
            'status'       => 'open',
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $alertId = (int) $this->db->insertID();

        $this->notifications->notify($farmId, null, 'iot_alert', lang('DFMS.iot.alert_title'), $message, [
            'alert_id'  => $alertId,
            'device_id' => $deviceId,
            'animal_id' => $animalId,
            'metric'    => $metric,
            'value'     => $value,
            'severity'  => $severity,
        ]);

        return ['id' => $alertId, 'type' => $alertType, 'severity' => $severity, 'status' => 'open'];
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function recordedAt(mixed $raw, array $settings): string
    {
        if ($raw === null || $raw === '') {
            return gmdate('Y-m-d H:i:s');
        }

        try {
            if (is_int($raw) || is_float($raw) || (is_string($raw) && ctype_digit($raw) && strlen($raw) >= 10)) {
                $stamp = new DateTimeImmutable('@' . (int) $raw);
            } else {
                $stamp = new DateTimeImmutable((string) $raw);
            }
        } catch (Throwable) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.timestamp'),
                422,
                ['recorded_at' => lang('DFMS.iot.error.timestamp')],
            );
        }

        $drift = (int) ($settings['max_clock_drift_minutes'] ?? 1440);
        $age   = (int) ($settings['max_age_minutes'] ?? 10080);
        $now   = new DateTimeImmutable('now');
        $delta = $stamp->getTimestamp() - $now->getTimestamp();

        if ($delta > $drift * 60) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.future', [(string) $drift]),
                422,
                ['recorded_at' => lang('DFMS.iot.error.future', [(string) $drift])],
            );
        }

        if ($delta < -$age * 60) {
            throw new IotIngestionException(
                lang('DFMS.iot.error.stale', [(string) $age]),
                422,
                ['recorded_at' => lang('DFMS.iot.error.stale', [(string) $age])],
            );
        }

        return $stamp->format('Y-m-d H:i:s');
    }

    private function animalBelongsTo(int $farmId, int $animalId): bool
    {
        return $this->db->table('animals')
            ->where('farm_id', $farmId)
            ->where('id', $animalId)
            ->countAllResults() > 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(int $farmId): array
    {
        if ($farmId <= 0) {
            return [];
        }

        $settings = service('farmContext')->setting('iot', [], $farmId);

        return is_array($settings) ? $settings : [];
    }

    private function normalizeUnit(string $unit): string
    {
        return strtolower(str_replace(['°', ' '], '', trim($unit)));
    }

    private function format(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
