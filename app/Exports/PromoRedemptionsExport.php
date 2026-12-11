<?php

namespace App\Exports;

use App\Models\PromoRedemption;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PromoRedemptionsExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        // Admin platform mengekspor seluruh pemakaian promo lintas tenant
        return PromoRedemption::withoutGlobalScopes()
            ->with(['promo', 'order', 'tenant'])
            ->latest()
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Kode Promo',
            'Tenant',
            'No. Order',
            'Diskon (IDR)',
            'Status',
            'Tanggal',
        ];
    }

    /**
     * @param  PromoRedemption  $redemption
     * @return list<mixed>
     */
    public function map($redemption): array
    {
        return [
            $this->escapeCsvCell($redemption->promo?->code ?? '-'),
            $this->escapeCsvCell($redemption->tenant?->name ?? '-'),
            $this->escapeCsvCell($redemption->order?->order_number ?? '-'),
            $redemption->amount,
            $redemption->status->label(),
            $redemption->created_at?->format('Y-m-d H:i:s') ?? '-',
        ];
    }

    protected function escapeCsvCell(mixed $value): string
    {
        $text = (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
