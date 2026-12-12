<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AnakImport implements ToCollection, WithHeadingRow
{
    public function headingRow(): int
    {
        return 2;
    }

    public function collection(Collection $rows): void
    {
        // Data akan diproses oleh controller melalui method import di AnakController
        // Method ini hanya Collection rows untuk compatibilitas dengan package
    }

    /**
     * Get the valid rules that should be applied to the data.
     *
     * @param array $row
     *
     * @return array
     */
    public function rules(array $row): array
    {
        //
    }
}