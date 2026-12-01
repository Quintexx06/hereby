<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Opens of a plain hereby.ch link from a pitch mail, «?von=<ref>», counted
 * like a demo open (spec 2026-12-01-demo-opens). Team-only; no IP, no person.
 *
 * @property int $id
 * @property string $ref
 * @property int $opens Browser sessions that showed the page.
 * @property Carbon|null $first_opened_at
 * @property Carbon|null $last_opened_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ref'])]
class LinkVisit extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opens' => 'integer',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
        ];
    }
}
