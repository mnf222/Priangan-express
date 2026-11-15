<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifZona extends Model
{
    protected $primaryKey = 'zona';
public $incrementing = false;
protected $keyType = 'string';
protected $fillable = ['zona', 'harga_per_kg'];
}
