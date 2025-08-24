<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dashboard extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'icon',
        'encrypt',
        'initialEncrypt',
        'useTree',
        'tree',
        'selectedTreeNode',
        'treeExpandedKeys',
        'verticalCompact',
    ];

    protected $casts = [
        'tree' => 'array',
        'selectedTreeNode' => 'array',
        'treeExpandedKeys' => 'array',
        'encrypt' => 'boolean',
        'initialEncrypt' => 'boolean',
        'useTree' => 'boolean',
        'verticalCompact' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function blocks()
    {
        return $this->hasMany(Block::class);
    }
}
