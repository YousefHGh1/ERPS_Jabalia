<?php

namespace App\Support;

class DependentLifeStatus
{
    /**
     * Read the relative's life status from the citizen API's common field names.
     * Returns null when the service does not provide a recognizable value.
     */
    public static function fromCitizenRelative(array $relative): ?bool
    {
        $keys = [
            'IS_DEAD_DESC', 'is_dead_desc', 'IS_DECEASED_DESC', 'is_deceased_desc',
            'IS_DECEASED', 'is_deceased', 'IS_DEAD', 'is_dead', 'IS_DEAD_CD', 'is_dead_cd',
            'DECEASED', 'deceased', 'DEAD', 'dead',
            'DEATH_STATUS', 'death_status', 'DECEASED_STATUS', 'deceased_status',
            'DEATH_FLAG', 'death_flag', 'DEAD_FLAG', 'dead_flag',
            'RELATIVE_STATUS', 'relative_status', 'RELATIVE_LIFE_STATUS', 'relative_life_status',
            'DECEASED_INDICATOR', 'deceased_indicator',
            'LIFE_STATUS', 'life_status',
            'SOCIAL_STATUS', 'SOCIAL_STATUS_DESC', 'social_status', 'socialStatus',
        ];

        foreach (['DEATH_DT', 'DEATH_DATE', 'death_date', 'DATE_OF_DEATH', 'date_of_death'] as $deathDateKey) {
            if (! empty($relative[$deathDateKey])) {
                return true;
            }
        }

        foreach ($keys as $key) {
            if (! array_key_exists($key, $relative) || $relative[$key] === null || $relative[$key] === '') {
                continue;
            }

            $value = $relative[$key];
            if (is_bool($value)) {
                return $value;
            }
            if (is_int($value) || is_float($value)) {
                if ((int) $value === 1) {
                    return true;
                }
                if ((int) $value === 0) {
                    return false;
                }

                continue;
            }

            $normalized = mb_strtolower(trim((string) $value));
            if (str_contains($normalized, 'غير متوف') || str_contains($normalized, 'على قيد الحياة')) {
                return false;
            }
            if (in_array($normalized, ['1', 'true', 'yes', 'y', 'dead', 'deceased', 'died', 'متوفى', 'متوفاة', 'متوفي', 'متوفية', 'وفاة'], true)
                || str_contains($normalized, 'متوف')) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'no', 'n', 'alive', 'living', 'حي', 'حية'], true)) {
                return false;
            }
        }

        return null;
    }

    public static function descriptionFromCitizenBasic(array $basic): ?string
    {
        foreach (['IS_DEAD_DESC', 'is_dead_desc', 'DECEASED_DESC', 'deceased_desc'] as $key) {
            if (isset($basic[$key]) && trim((string) $basic[$key]) !== '') {
                return trim((string) $basic[$key]);
            }
        }

        $isDeceased = self::fromCitizenRelative($basic);
        return $isDeceased === null ? null : ($isDeceased ? 'متوفى' : 'على قيد الحياة');
    }

    public static function attributesFromCitizenBasic(array $basic): array
    {
        $attributes = [];
        $isDeceased = self::fromCitizenRelative($basic);
        $description = self::descriptionFromCitizenBasic($basic);

        if ($isDeceased !== null) {
            $attributes['is_deceased'] = $isDeceased;
        }
        if ($description !== null) {
            $attributes['life_status'] = $description;
        }

        return $attributes;
    }
}
