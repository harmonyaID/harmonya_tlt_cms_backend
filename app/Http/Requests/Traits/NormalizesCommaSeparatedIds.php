<?php

namespace App\Http\Requests\Traits;

trait NormalizesCommaSeparatedIds
{
    /**
     * Normalize comma-separated ID strings (e.g. "1,2,3") from multipart/form-data
     * into arrays of integers/strings before validation.
     */
    protected function normalizeCommaSeparatedIds(array $keys): void
    {
        $updates = [];

        foreach ($keys as $key) {
            if ($this->has($key) && is_string($this->input($key))) {
                $values = array_values(array_filter(
                    array_map('trim', explode(',', $this->input($key))),
                    static fn ($value) => $value !== ''
                ));
                $updates[$key] = $values;
            }
        }

        if (! empty($updates)) {
            $this->merge($updates);
        }
    }
}
