<?php

namespace Tests\Unit\Services;

use App\Services\Crm\ContactCsvExporter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContactCsvExporterTest extends TestCase
{
    #[DataProvider('dangerous')]
    public function test_sel_berawalan_karakter_rumus_dinetralkan(string $input): void
    {
        $this->assertSame("'".$input, (new ContactCsvExporter)->safeCell($input));
    }

    /** @return array<string, array{string}> */
    public static function dangerous(): array
    {
        return ['sama dengan' => ['=1+1'], 'plus' => ['+62812'], 'minus' => ['-cmd'], 'at' => ['@SUM(A1)'], 'tab' => ["\tx"]];
    }

    public function test_sel_aman_tidak_diubah(): void
    {
        $exporter = new ContactCsvExporter;

        $this->assertSame('Budi', $exporter->safeCell('Budi'));
        $this->assertSame('', $exporter->safeCell(''));
        $this->assertSame(3, $exporter->safeCell(3));
        $this->assertNull($exporter->safeCell(null));
    }
}
