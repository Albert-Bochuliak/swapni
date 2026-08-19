<?php

use Illuminate\Container\Container;

if (!function_exists('app')) {
    /**
     * Resolves a service from the container or returns container instance.
     *
     * @param mixed $key Binding key; null returns container instance.
     * @param mixed $default Default value when resolving fails.
     * @return mixed
     */
    function app($key = null, $default = null)
    {
        if ($key === null) {
            return Container::getInstance();
        }

        try {
            return Container::getInstance()->make($key);
        } catch (\Exception $e) {
            return $default;
        }
    }
}

if (!function_exists('env')) {
    /**
     * Reads environment variable and normalizes common scalar string values.
     *
     * @param string $key Environment variable key.
     * @param mixed $default Value returned when variable is missing.
     * @return mixed
     */
    function env($key, $default = null)
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        return match (strtolower($value)) {
            'true' => true,
            'false' => false,
            'null' => null,
            default => $value,
        };
    }
}

if (!function_exists('storage_path')) {
    /**
     * Builds absolute path in storage directory.
     *
     * @param string $path Optional relative storage path.
     * @return string
     */
    function storage_path($path = '')
    {
        $base = __DIR__ . '/../storage';
        return $path ? $base . '/' . $path : $base;
    }
}