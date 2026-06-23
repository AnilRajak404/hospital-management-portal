<?php

namespace App\Exports;

use App\Models\Patient;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

class PatientExport implements
    FromView,
    WithTitle,
    ShouldAutoSize,
    WithEvents,
    WithColumnFormatting
{
    public function view(): View
    {
        return view("exports.patients", [
            "patients" => Patient::with("user")->get(),
        ]);
    }

    public function title(): string
    {
        return "Patients";
    }
    public function columnFormats(): array
    {
        return [
            "E" => "0",
        ];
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
