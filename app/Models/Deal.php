<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deal extends Model
{
    public const STAGES = [
        'new' => 'New',
        'progress' => 'In Progress',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'title',
        'amount',
        'stage',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class)->withTrashed();
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }
}
