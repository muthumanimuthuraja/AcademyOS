<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamMessage extends Model
{
    protected $fillable = ['tenant_id', 'author_id', 'channel', 'parent_id', 'request_id', 'body'];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
