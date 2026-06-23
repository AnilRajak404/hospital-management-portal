<?php

namespace App\Exports;

use App\Models\ServiceDepartment;
use App\Models\ServiceType;
use Auth;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class ServiceTypeExport implements
    FromView,
    WithTitle,
    ShouldAutoSize,
    WithEvents
{
    public function view(): View
    {
        return view("exports.servicedepartment.servicetype", [
            "services" => ServiceType::where(
                "tenant_id",
                Auth::user()->tenant_id
            )->get(),
        ]);
    }

    public function title(): string
    {
        return "Services Type";
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $cellRange = "A1:W1"; // All headers
                $event->sheet
                    ->getDelegate()
                    ->getStyle($cellRange)
                    ->getFont()
                    ->setSize(14);
            },
        ];
    }
}
