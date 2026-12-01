<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'path',
        'visitor',
        'referrer',
    ];

    public function source(): string
    {
        $host = parse_url((string) $this->referrer, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'Direct';
    }
}
