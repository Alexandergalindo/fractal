<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ZPago extends Model
{
    protected $table = 'z_pago';
    protected $primaryKey = 'idpago';
    
    protected $fillable = [
        'periodo_pago'
       
    ];
}
