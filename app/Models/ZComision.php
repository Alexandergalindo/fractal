<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ZComision extends Model
{
    protected $table = 'z_comision';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'comision'
       
    ];
}
