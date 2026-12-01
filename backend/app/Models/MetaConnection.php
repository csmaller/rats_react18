<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['app_id', 'app_secret', 'page_id', 'page_name', 'ig_user_id', 'access_token'])]
class MetaConnection extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'app_secret' => 'encrypted',
            'access_token' => 'encrypted',
            'connected_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static;
    }

    public function isReady(): bool
    {
        return filled($this->app_id) && filled($this->app_secret);
    }

    public function isConnected(): bool
    {
        return $this->isReady() && filled($this->ig_user_id) && filled($this->access_token);
    }
}
