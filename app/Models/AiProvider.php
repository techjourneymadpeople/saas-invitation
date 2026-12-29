<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AiProvider extends Model
{
    use LogsActivity;

    public const DRIVER_GEMINI = 'gemini';

    public const DRIVER_OPENAI_COMPATIBLE = 'openai_compatible';

    protected $fillable = [
        'name',
        'driver',
        'model',
        'base_url',
        'api_key',
        'is_default',
        'is_active',
        'timeout_seconds',
        'settings',
        'last_tested_at',
        'last_test_status',
    ];

    protected $hidden = [
        'api_key',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'timeout_seconds' => 'integer',
            'settings' => 'array',
            'last_tested_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('ai-providers')
            ->logOnly(['name', 'driver', 'model', 'base_url', 'is_default', 'is_active', 'timeout_seconds'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return array<string, string>
     */
    public static function driverOptions(): array
    {
        return [
            self::DRIVER_GEMINI => 'Google Gemini',
            self::DRIVER_OPENAI_COMPATIBLE => 'OpenAI / OpenAI-Compatible (OpenRouter, Groq, dll.)',
        ];
    }

    public function driverLabel(): string
    {
        return self::driverOptions()[$this->driver] ?? $this->driver;
    }

    public function maskedApiKey(): string
    {
        $raw = (string) $this->api_key;
        if ($raw === '') {
            return '-';
        }

        $len = strlen($raw);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return substr($raw, 0, 4).str_repeat('*', max(4, $len - 8)).substr($raw, -4);
    }
}
