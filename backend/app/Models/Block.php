<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Block extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'dashboard_id',
        'i',
        'x',
        'y',
        'w',
        'h',
        'type',
        'treeNode',
        'inputValues',
        'transparent',
        'hideResizeHandle',
        'showScroll',
        'noPadding',
        'blur',
    ];

    protected $casts = [
        'transparent' => 'boolean',
        'hideResizeHandle' => 'boolean',
        'showScroll' => 'boolean',
        'noPadding' => 'boolean',
        'blur' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dashboard()
    {
        return $this->belongsTo(Dashboard::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function states()
    {
        return $this->morphMany(State::class, 'stateful');
    }
}
