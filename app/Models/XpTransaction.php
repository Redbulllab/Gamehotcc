<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class XpTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'amount', 'reason', 'source_type', 'source_id'];
}
