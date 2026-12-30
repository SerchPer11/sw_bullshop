<?php

namespace App\Models\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerAddress extends Model
{
    use SoftDeletes;

    protected $table = 'customer_addresses';

    protected $fillable = [
        'user_id',
        'street',
        'outdoor_number',
        'indoor_number',
        'colony',
        'city',
        'state',
        'postal_code',
        'references',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
