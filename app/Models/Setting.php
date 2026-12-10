<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\InvalidatesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** O setare a site-ului: cheie („contact.phone”) → valoare. Se citește prin App\Support\Settings. */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use InvalidatesContentCache;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
