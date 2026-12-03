<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alternativa extends Model
{
    protected $fillable = [
        'nombre',
        'aplica_a',
        'instrucciones',
    ];

    public function users(){
        //muchos a muchoas
        return $this->belongsToMany(User::class, 'dueno_alternativas');
    }
}

