<?php

namespace App\Models;

use App\Models\User;
use App\Models\Member;
use App\Models\DetailOrder;
use App\Models\Export\TransactionExport;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'member_id',
        'user_id',
        'total_price',
        'total_pay',
        'total_return',
        'poin',
        'total_poin',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $today = now()->format('dmy');

            // Hitung jumlah transaksi yang dibuat hari ini
            $countToday = self::whereDate('created_at', now()->toDateString())->count() + 1;

            // Format urutan 4 digit (misal: 0001, 0002, dst)
            $invoiceNumber = 'INV-' . $today . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            $model->invoice_number = $invoiceNumber;
        });
    }

    public function member(){
        return $this->belongsTo(Member::class, 'member_id');
    }


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function details()
{
    return $this->hasMany(DetailOrder::class, 'transaction_id');
}
}
