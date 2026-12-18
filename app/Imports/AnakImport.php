<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AnakImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void
    {
        // Data diproses oleh AnakController.
    }

    public function headingRow(): int
    {
        return 1;
    }
}
