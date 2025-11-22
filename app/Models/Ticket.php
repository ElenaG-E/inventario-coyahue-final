<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ticket extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    protected $fillable = ['equipo_id', 'titulo', 'descripcion', 'estado', 'fecha_creacion'];

    public function equipo()
    {
        return $this->belongsTo(Equipo::class);
    }
}