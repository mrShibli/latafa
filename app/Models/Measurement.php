<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $profile_name
 * @property float|null $chest
 * @property float|null $waist
 * @property float|null $hip
 * @property float|null $kameez_length
 * @property float|null $sleeve_length
 * @property float|null $shoulder
 * @property float|null $armhole
 * @property float|null $trouser_length
 * @property string $unit
 */
class Measurement extends Model
{
    protected $fillable = [
        'user_id',
        'profile_name',
        'chest',
        'waist',
        'hip',
        'kameez_length',
        'sleeve_length',
        'shoulder',
        'armhole',
        'trouser_length',
        'unit',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
