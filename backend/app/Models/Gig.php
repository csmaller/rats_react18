<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['gig_date', 'starts_at', 'ends_at', 'venue', 'location', 'description', 'flyer_path'])]
class Gig extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gig_date' => 'date',
        ];
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->whereDate('gig_date', '>=', self::today())
            ->orderBy('gig_date')
            ->orderBy('starts_at')
            ->orderBy('id');
    }

    public function scopeArchive(Builder $query): Builder
    {
        return $query
            ->whereDate('gig_date', '<', self::today())
            ->orderByDesc('gig_date')
            ->orderByDesc('starts_at')
            ->orderByDesc('id');
    }

    public static function today(): string
    {
        return now('America/Denver')->toDateString();
    }

    /**
     * @return array{id: int, date: string, date_label: string, starts_at: string, ends_at: string, venue: string, location: ?string, description: ?string, flyer: ?string}
     */
    public function schedule(): array
    {
        $day = CarbonImmutable::parse($this->gig_date->toDateString());

        return [
            'id' => $this->id,
            'date' => $day->toDateString(),
            'date_label' => $day->format('D, M j, Y'),
            'starts_at' => self::clock($this->starts_at),
            'ends_at' => self::clock($this->ends_at),
            'venue' => $this->venue,
            'location' => $this->location,
            'description' => $this->description,
            'flyer' => $this->flyer_path,
        ];
    }

    public function formTime(string $field): string
    {
        $value = (string) $this->getAttribute($field);

        return strlen($value) >= 5 ? substr($value, 0, 5) : '';
    }

    private static function clock(mixed $value): string
    {
        $time = (string) $value;

        if ($time === '') {
            return '';
        }

        $format = strlen($time) === 5 ? 'H:i' : 'H:i:s';

        return CarbonImmutable::createFromFormat($format, $time)->format('g:i A');
    }
}
