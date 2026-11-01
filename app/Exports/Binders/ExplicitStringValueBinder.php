<?php

namespace App\Exports\Binders;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\IValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;

class ExplicitStringValueBinder extends DefaultValueBinder implements IValueBinder
{
    /**
     * Bind value ke dalam sel spreadsheet secara aman.
     * Mencegah kerentanan CSV / Formula Injection (CWE-1236).
     * Seluruh nilai string ditetapkan secara eksplisit bertipe TYPE_STRING
     * sehingga formula seperti =1+1, @SUM, -1, +1 tidak dieksekusi oleh Excel,
     * tanpa menambahkan tanda kutip yang tampak pada antarmuka pengguna.
     *
     * @param  Cell  $cell
     * @param  mixed  $value
     * @return bool
     */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $sanitized = StringHelper::sanitizeUTF8($value);
            $cell->setValueExplicit($sanitized, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
