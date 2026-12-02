<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    use LogsActivity;

    protected $fillable = ['from_path', 'to_path', 'status_code'];

    public function activityModule(): string
    {
        return 'seo';
    }
}
