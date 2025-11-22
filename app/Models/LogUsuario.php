<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LogUsuario extends Model
{
    use HasFactory;

    protected $table = 'logs_usuarios';

    protected $fillable = ['usuario_id', 'accion', 'fecha'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }
}