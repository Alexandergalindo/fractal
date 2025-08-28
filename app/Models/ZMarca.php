<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// app/Models/ZMarca.php
class ZMarca extends Model
{
    protected $table = 'z_marca';
    protected $primaryKey = 'idmarca';

    protected $fillable = ['name_marca'];
}