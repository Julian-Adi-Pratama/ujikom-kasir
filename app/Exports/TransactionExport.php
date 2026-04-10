<?php

namespace App\Exports;

use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TransactionExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Transaction::with('user', 'member')->get()->map(function($transaction) {
            return [
                'invoice_number' => $transaction->invoice_number,
                'member_name' => $transaction->member->name ?? 'Non-member',
                'Kasir' => $transaction->user->name,
                'total_price' => $transaction->total_price,
                'total_pay' => $transaction->total_pay,
                'total_return' => $transaction->total_return,
                'created_at' => $transaction->created_at->format('Y-m-d H:i:s')
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Invoice Number',
            'Member',
            'Kasir',
            'Total Harga',
            'Total Bayar',
            'Kembalian',
            'Tanggal Transaksi'
        ];
    }
}
