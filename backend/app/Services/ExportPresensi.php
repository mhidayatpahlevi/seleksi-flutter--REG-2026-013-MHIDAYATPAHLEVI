<?php

namespace App\Services;

use Dompdf\Dompdf;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class ExportPresensi
{
    public function download(iterable $records, string $type, string $bulan, string $format, ?object $pegawai = null): Response
    {
        $rekap = $type === 'rekap';
        $title = ($rekap ? 'Rekap presensi bulanan' : 'Riwayat presensi').' · '.Carbon::parse($bulan.'-01')->locale('id')->isoFormat('MMMM YYYY');
        $filename = "$type-presensi-$bulan.$format";
        $headers = ['NIP', 'Nama', 'Unit kerja', ...($rekap ? ['Hadir', 'Terlambat', 'Lengkap', 'Tanpa jam pulang', 'Pulang awal'] : ['Tanggal', 'Masuk (WIB)', 'Pulang (WIB)', 'Status'])];
        $rows = $this->rows($records, $rekap, $pegawai);
        if ($format === 'pdf') {
            $pdf = new Dompdf;
            $pdf->setPaper('A4', 'landscape');
            $pdf->loadHtml(view('laporan', compact('title', 'headers', 'rows', 'rekap'))->render(), 'UTF-8');
            $pdf->render();

            return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$filename.'"', 'Cache-Control' => 'private, no-store']);
        }

        return response()->streamDownload(function () use ($rows, $headers, $title, $rekap): void {
            $book = new Spreadsheet;
            $sheet = $book->getActiveSheet();
            $sheet->setTitle($rekap ? 'Rekap' : 'Riwayat');
            $last = $rekap ? 'H' : 'G';
            $sheet->mergeCells("A1:{$last}1")->setCellValue('A1', $title);
            $sheet->fromArray($headers, null, 'A2');
            $sheet->getStyle("A1:{$last}2")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '294C87']],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(26);
            $sheet->getRowDimension(2)->setRowHeight(21);
            $sheet->freezePane('D3');
            $line = 2;
            foreach ($rows as $row) {
                $line++;
                foreach ($row as $index => $value) {
                    $sheet->setCellValueExplicit([$index + 1, $line], $value, is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
            $sheet->setAutoFilter("A2:$last$line");
            foreach (range('A', $last) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }

    private function rows(iterable $records, bool $rekap, ?object $pegawai): \Generator
    {
        foreach ($records as $row) {
            $person = $pegawai ?? $row;
            $identity = [(string) $person->nip, $person->nama, $person->nama_unit];
            if ($rekap) {
                $hadir = (int) $row->hadir;
                $lengkap = (int) $row->lengkap;
                yield [...$identity, $hadir, (int) $row->terlambat, $lengkap, $hadir - $lengkap, (int) $row->awal];
            } else {
                yield [...$identity, $row->tanggal, $this->time($row->jam_masuk), $this->time($row->jam_pulang), ucfirst($row->status).($row->pulang_awal ? ' · Pulang awal' : '')];
            }
        }
    }

    private function time(?string $value): string
    {
        return $value ? Carbon::parse($value)->timezone('Asia/Jakarta')->format('H:i') : '—';
    }
}
