<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssueReport extends Model
{
    protected $fillable = [
        'email',
        'message',
        'page_title',
        'page_url',
        'ip',
    ];
}