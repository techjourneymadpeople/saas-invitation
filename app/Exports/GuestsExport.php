<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Guest;
use App\Support\SpreadsheetHelper;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class GuestsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        protected Event $event,
        protected string $invitationSlug,
    ) {}

    public function query(): Builder
    {
        return Guest::query()
            ->where('tenant_id', $this->event->tenant_id)
            ->where('event_id', $this->event->id)
            ->with('category')
            ->orderBy('name');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama',
            'Kategori',
            'Telepon',
            'Email',
            'Pax',
            'Status Undangan',
            'Kode Tamu',
            'Link Personal',
        ];
    }

    /**
     * @param  Guest  $guest
     * @return list<string|int>
     */
    public function map($guest): array
    {
        return [
            SpreadsheetHelper::escapeFormula($guest->name),
            SpreadsheetHelper::escapeFormula($guest->category?->name ?? '-'),
            SpreadsheetHelper::escapeFormula($guest->phone ?? ''),
            SpreadsheetHelper::escapeFormula($guest->email ?? ''),
            $guest->pax,
            SpreadsheetHelper::escapeFormula($guest->invite_status->label()),
            SpreadsheetHelper::escapeFormula($guest->code),
            SpreadsheetHelper::escapeFormula($guest->personalLink($this->invitationSlug)),
        ];
    }
}
