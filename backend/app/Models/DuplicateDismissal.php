<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Par de registos próximos marcado como "não é duplicado" (record_a_id < record_b_id). */
class DuplicateDismissal extends Model
{
    protected $fillable = ['record_a_id', 'record_b_id', 'user_id'];
}
