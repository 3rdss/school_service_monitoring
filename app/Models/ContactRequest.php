<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactRequest extends Model
{
    protected $fillable = [
        'barangay_office_name',
        'contact_person',
        'email',
        'phone',
        'message',
        'status',
    ];
}
