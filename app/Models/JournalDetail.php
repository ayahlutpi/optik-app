<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Observers\JournalDetailObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy([JournalDetailObserver::class])]
class JournalDetail extends Model
{
    protected $guarded = [];

    // Relasi ke tabel Accounts (COA)
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}