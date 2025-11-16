<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\Spj;
use App\Models\Luaran;
use App\Models\Kontrak;
use App\Models\MonevLogbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('report.index');
    }

    public function proposal(): View
    {
        $proposals = Proposal::with(['dosenKetua', 'skemaHibah', 'statusLog'])
            ->whereIn('status', ['selesai', 'arsip']) // Hanya menampilkan proposal yang selesai
            ->orderBy('created_at', 'desc')
            ->get();

        return view('report.proposal', compact('proposals'));
    }

    public function keuangan(): View
    {
        $spj = Spj::with(['proposal.dosenKetua', 'kontrak'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('report.keuangan', compact('spj'));
    }

    public function progres(): View
    {
        $logbooks = MonevLogbook::with(['proposal.dosenKetua'])
            ->orderBy('tanggal', 'desc')
            ->get();

        return view('report.progres', compact('logbooks'));
    }

    public function luaran(): View
    {
        $luarans = Luaran::with(['proposal.dosenKetua'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('report.luaran', compact('luarans'));
    }

    public function rekonsiliasi(): View
    {
        $proposals = Proposal::with(['dosenKetua', 'skemaHibah'])
            ->whereIn('status', ['selesai', 'arsip']) // Hanya menampilkan proposal yang selesai
            ->get();

        $spj = Spj::with(['proposal.dosenKetua', 'kontrak'])
            ->get();

        $luarans = Luaran::with(['proposal.dosenKetua'])
            ->get();

        $logbooks = MonevLogbook::with(['proposal.dosenKetua'])
            ->get();

        return view('report.rekonsiliasi', compact('proposals', 'spj', 'luarans', 'logbooks'));
    }

    public function exportProposalToPdf()
    {
        $proposals = Proposal::with(['dosenKetua', 'skemaHibah', 'statusLog'])
            ->whereIn('status', ['selesai', 'arsip']) // Hanya menampilkan proposal yang selesai
            ->orderBy('created_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('report.proposal_pdf', compact('proposals'));
        return $pdf->download('laporan_proposal.pdf');
    }

    public function exportSingleProposalToPdf(Proposal $proposal)
    {
        $proposal->load([
            'dosenKetua',
            'skemaHibah',
            'prodi.jurusan', // Load jurusan through prodi untuk menghindari masalah relasi hasOneThrough
            'anggota.user',
            'mitra',
            'rabItems',
            'luaranProposal',
            'luaran',
            'penugasanReviewer.reviewer',
            'penugasanReviewer.penilaian',
            'keputusan',
            'kontrak.termin',
            'spj',
            'monevLogbook'
        ]);

        $pdf = Pdf::loadView('report.proposal_detail_pdf', compact('proposal'));
        return $pdf->download('proposal_'.$proposal->id.'_detail.pdf');
    }

    public function exportProposalDetailToPdf(Proposal $proposal)
    {
        $proposal->load([
            'dosenKetua',
            'skemaHibah',
            'prodi.jurusan', // Load jurusan through prodi untuk menghindari masalah relasi hasOneThrough
            'anggota.user',
            'mitra',
            'rabItems',
            'luaranProposal',
            'luaran',
            'penugasanReviewer.reviewer',
            'penugasanReviewer.penilaian',
            'keputusan',
            'kontrak.termin',
            'spj',
            'monevLogbook'
        ]);

        $pdf = Pdf::loadView('report.proposal_detail_pdf', compact('proposal'));
        return $pdf->download('proposal_'.$proposal->id.'_detail_lengkap.pdf');
    }

    public function exportProposalDetailToExcel(Proposal $proposal)
    {
        $proposal->load([
            'dosenKetua',
            'skemaHibah',
            'prodi',
            'jurusan',
            'anggota.user',
            'mitra',
            'rabItems',
            'luaranProposal',
            'luaran',
            'penugasanReviewer.reviewer',
            'penugasanReviewer.penilaian',
            'keputusan',
            'kontrak.termin',
            'spj',
            'monevLogbook'
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Sheet 1: Detail Proposal Utama
        $sheet->setCellValue('A1', 'Detail Proposal');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Kode');
        $sheet->setCellValue('B2', $proposal->kode);
        $sheet->setCellValue('A3', 'Judul');
        $sheet->setCellValue('B3', $proposal->judul);
        $sheet->setCellValue('A4', 'Ketua');
        $sheet->setCellValue('B4', $proposal->dosenKetua->name ?? 'N/A');
        $sheet->setCellValue('A5', 'Skema');
        $sheet->setCellValue('B5', $proposal->skemaHibah->nama_skema ?? 'N/A');
        $sheet->setCellValue('A6', 'Status');
        $sheet->setCellValue('B6', $proposal->status);
        $sheet->setCellValue('A7', 'Total Usulan');
        $sheet->setCellValue('B7', $proposal->total_usulan);

        // Sheet 2: Anggota Tim
        $spreadsheet->createSheet(1);
        $sheet = $spreadsheet->setActiveSheetIndex(1);
        $sheet->setTitle('Anggota Tim');

        $sheet->setCellValue('A1', 'Anggota Tim');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Nama');
        $sheet->setCellValue('B2', 'Peran');
        $sheet->setCellValue('C2', 'Email');

        $row = 3;
        foreach ($proposal->anggota as $anggota) {
            $sheet->setCellValue('A' . $row, $anggota->user->name ?? 'N/A');
            $sheet->setCellValue('B' . $row, $anggota->peran);
            $sheet->setCellValue('C' . $row, $anggota->user->email ?? 'N/A');
            $row++;
        }

        // Sheet 3: RAB (Rencana Anggaran Biaya)
        $spreadsheet->createSheet(2);
        $sheet = $spreadsheet->setActiveSheetIndex(2);
        $sheet->setTitle('RAB');

        $sheet->setCellValue('A1', 'Rencana Anggaran Biaya');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Uraian');
        $sheet->setCellValue('B2', 'Jumlah');
        $sheet->setCellValue('C2', 'Harga Satuan');
        $sheet->setCellValue('D2', 'Total');

        $row = 3;
        foreach ($proposal->rabItems as $item) {
            $sheet->setCellValue('A' . $row, $item->uraian);
            $sheet->setCellValue('B' . $row, $item->qty);
            $sheet->setCellValue('C' . $row, $item->harga_satuan);
            $sheet->setCellValue('D' . $row, $item->total);
            $row++;
        }

        // Sheet 4: Luaran
        $spreadsheet->createSheet(3);
        $sheet = $spreadsheet->setActiveSheetIndex(3);
        $sheet->setTitle('Luaran');

        $sheet->setCellValue('A1', 'Luaran');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Jenis');
        $sheet->setCellValue('B2', 'Judul');
        $sheet->setCellValue('C2', 'Tahun');
        $sheet->setCellValue('D2', 'Status Verifikasi');

        $row = 3;
        foreach ($proposal->luaran as $luaran) {
            $sheet->setCellValue('A' . $row, $luaran->jenis);
            $sheet->setCellValue('B' . $row, $luaran->judul);
            $sheet->setCellValue('C' . $row, $luaran->tahun);
            $sheet->setCellValue('D' . $row, $luaran->status_verifikasi);
            $row++;
        }

        // Sheet 5: Evaluasi
        $spreadsheet->createSheet(4);
        $sheet = $spreadsheet->setActiveSheetIndex(4);
        $sheet->setTitle('Evaluasi');

        $sheet->setCellValue('A1', 'Evaluasi');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A2', 'Reviewer');
        $sheet->setCellValue('B2', 'Total Skor');
        $sheet->setCellValue('C2', 'Rekomendasi');
        $sheet->setCellValue('D2', 'Tanggal');

        $row = 3;
        foreach ($proposal->penugasanReviewer as $penugasan) {
            foreach ($penugasan->penilaian as $penilaian) {
                $sheet->setCellValue('A' . $row, $penugasan->reviewer->name ?? 'N/A');
                $sheet->setCellValue('B' . $row, $penilaian->total_skor);
                $sheet->setCellValue('C' . $row, $penilaian->rekomendasi);
                $sheet->setCellValue('D' . $row, $penilaian->created_at->format('d/m/Y'));
                $row++;
            }
        }

        // Set active sheet back to first
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'proposal_'.$proposal->id.'_detail_lengkap_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportSingleSpjToPdf(Spj $spj)
    {
        $spj->load(['proposal.dosenKetua', 'kontrak', 'spjItem']);

        $pdf = Pdf::loadView('report.spj_single_pdf', compact('spj'));
        return $pdf->download('spj_'.$spj->id.'_detail.pdf');
    }

    public function exportSingleSpjToExcel(Spj $spj)
    {
        $spj->load(['proposal.dosenKetua', 'kontrak', 'spjItem']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Detail SPJ');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $sheet->setCellValue('A3', 'ID SPJ');
        $sheet->setCellValue('B3', $spj->id);
        $sheet->setCellValue('A4', 'Proposal');
        $sheet->setCellValue('B4', $spj->proposal->judul ?? 'N/A');
        $sheet->setCellValue('A5', 'Kontrak');
        $sheet->setCellValue('B5', $spj->kontrak->nomor ?? 'N/A');
        $sheet->setCellValue('A6', 'Ketua');
        $sheet->setCellValue('B6', $spj->proposal->dosenKetua->name ?? 'N/A');
        $sheet->setCellValue('A7', 'Total Realisasi');
        $sheet->setCellValue('B7', $spj->total_realisasi);

        // Item SPJ section
        $row = 9;
        $sheet->setCellValue('A' . $row, 'Daftar Item SPJ');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'Tanggal');
        $sheet->setCellValue('B' . $row, 'Uraian');
        $sheet->setCellValue('C' . $row, 'Qty');
        $sheet->setCellValue('D' . $row, 'Harga Satuan');
        $sheet->setCellValue('E' . $row, 'Total');
        $sheet->setCellValue('F' . $row, 'Bukti');
        $row++;

        foreach ($spj->spjItem as $item) {
            $sheet->setCellValue('A' . $row, $item->tanggal ? $item->tanggal->format('d/m/Y') : '-');
            $sheet->setCellValue('B' . $row, $item->uraian);
            $sheet->setCellValue('C' . $row, $item->qty);
            $sheet->setCellValue('D' . $row, $item->harga_satuan);
            $sheet->setCellValue('E' . $row, $item->total);
            $sheet->setCellValue('F' . $row, $item->bukti_uri ?? '-');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'spj_'.$spj->id.'_detail_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportSingleLogbookToPdf(MonevLogbook $logbook)
    {
        $logbook->load(['proposal.dosenKetua']);

        $pdf = Pdf::loadView('report.logbook_single_pdf', compact('logbook'));
        return $pdf->download('logbook_'.$logbook->id.'_detail.pdf');
    }

    public function exportSingleLogbookToExcel(MonevLogbook $logbook)
    {
        $logbook->load(['proposal.dosenKetua']);

        $logbooks = [$logbook]; // Array dengan satu logbook

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Proposal');
        $sheet->setCellValue('C1', 'Ketua');
        $sheet->setCellValue('D1', 'Aktivitas');
        $sheet->setCellValue('E1', 'Tanggal');
        $sheet->setCellValue('F1', 'Progres (%)');
        $sheet->setCellValue('G1', 'Kendala');

        $row = 2;
        foreach ($logbooks as $lb) {
            $sheet->setCellValue('A' . $row, $lb->id);
            $sheet->setCellValue('B' . $row, $lb->proposal->judul ?? 'N/A');
            $sheet->setCellValue('C' . $row, $lb->proposal->dosenKetua->name ?? 'N/A');
            $sheet->setCellValue('D' . $row, $lb->aktivitas);
            $sheet->setCellValue('E' . $row, $lb->tanggal ? $lb->tanggal->format('d/m/Y') : 'N/A');
            $sheet->setCellValue('F' . $row, $lb->progres_persen);
            $sheet->setCellValue('G' . $row, $lb->kendala ?: 'N/A');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'logbook_'.$logbook->id.'_detail_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportKeuanganToPdf()
    {
        $spj = Spj::with(['proposal.dosenKetua', 'kontrak', 'spjItem'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('report.keuangan_pdf', compact('spj'));
        return $pdf->download('laporan_keuangan.pdf');
    }

    public function exportProgresToPdf()
    {
        $logbooks = MonevLogbook::with(['proposal.dosenKetua'])
            ->orderBy('tanggal', 'desc')
            ->get();

        $pdf = Pdf::loadView('report.progres_pdf', compact('logbooks'));
        return $pdf->download('laporan_progres.pdf');
    }

    public function exportLuaranToPdf()
    {
        $luarans = Luaran::with(['proposal.dosenKetua'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('report.luaran_pdf', compact('luarans'));
        return $pdf->download('laporan_luaran.pdf');
    }

    public function exportRekonsiliasiToPdf()
    {
        $proposals = Proposal::with(['dosenKetua', 'skemaHibah'])
            ->whereIn('status', ['selesai', 'arsip']) // Hanya menampilkan proposal yang selesai
            ->get();

        $spj = Spj::with(['proposal.dosenKetua', 'kontrak'])
            ->get();

        $luarans = Luaran::with(['proposal.dosenKetua'])
            ->get();

        $logbooks = MonevLogbook::with(['proposal.dosenKetua'])
            ->get();

        $pdf = Pdf::loadView('report.rekonsiliasi_pdf', compact('proposals', 'spj', 'luarans', 'logbooks'));
        return $pdf->download('laporan_rekonsiliasi.pdf');
    }

    public function exportProposalToExcel()
    {
        $proposals = Proposal::with(['dosenKetua', 'skemaHibah', 'statusLog'])
            ->whereIn('status', ['selesai', 'arsip']) // Hanya menampilkan proposal yang selesai
            ->orderBy('created_at', 'desc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Kode');
        $sheet->setCellValue('B1', 'Judul');
        $sheet->setCellValue('C1', 'Ketua');
        $sheet->setCellValue('D1', 'Skema');
        $sheet->setCellValue('E1', 'Status');
        $sheet->setCellValue('F1', 'Tgl Usul');
        $sheet->setCellValue('G1', 'Total Usulan');

        $row = 2;
        foreach ($proposals as $proposal) {
            $sheet->setCellValue('A' . $row, $proposal->kode);
            $sheet->setCellValue('B' . $row, $proposal->judul);
            $sheet->setCellValue('C' . $row, $proposal->dosenKetua->name ?? 'N/A');
            $sheet->setCellValue('D' . $row, $proposal->skemaHibah->nama_skema ?? 'N/A');
            $sheet->setCellValue('E' . $row, $proposal->status);
            $sheet->setCellValue('F' . $row, $proposal->tgl_usul ? $proposal->tgl_usul->format('d/m/Y') : 'N/A');
            $sheet->setCellValue('G' . $row, $proposal->total_usulan);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_proposal_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportSingleProposalToExcel(Proposal $proposal)
    {
        $proposals = [$proposal]; // Array dengan satu proposal

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Kode');
        $sheet->setCellValue('B1', 'Judul');
        $sheet->setCellValue('C1', 'Ketua');
        $sheet->setCellValue('D1', 'Skema');
        $sheet->setCellValue('E1', 'Status');
        $sheet->setCellValue('F1', 'Tgl Usul');
        $sheet->setCellValue('G1', 'Total Usulan');

        $row = 2;
        foreach ($proposals as $prop) {
            $sheet->setCellValue('A' . $row, $prop->kode);
            $sheet->setCellValue('B' . $row, $prop->judul);
            $sheet->setCellValue('C' . $row, $prop->dosenKetua->name ?? 'N/A');
            $sheet->setCellValue('D' . $row, $prop->skemaHibah->nama_skema ?? 'N/A');
            $sheet->setCellValue('E' . $row, $prop->status);
            $sheet->setCellValue('F' . $row, $prop->tgl_usul ? $prop->tgl_usul->format('d/m/Y') : 'N/A');
            $sheet->setCellValue('G' . $row, $prop->total_usulan);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'proposal_'.$proposal->id.'_detail_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportKeuanganToExcel()
    {
        $spj = Spj::with(['proposal.dosenKetua', 'kontrak', 'spjItem'])
            ->orderBy('created_at', 'desc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'ID SPJ');
        $sheet->setCellValue('B1', 'Proposal');
        $sheet->setCellValue('C1', 'Kontrak');
        $sheet->setCellValue('D1', 'Ketua');
        $sheet->setCellValue('E1', 'Total Realisasi');
        $sheet->setCellValue('F1', 'Status Verifikasi');
        $sheet->setCellValue('G1', 'Tgl Verifikasi');

        $row = 2;
        foreach ($spj as $item) {
            $sheet->setCellValue('A' . $row, $item->id);
            $sheet->setCellValue('B' . $row, $item->proposal->judul ?? 'N/A');
            $sheet->setCellValue('C' . $row, $item->kontrak->nomor ?? 'N/A');
            $sheet->setCellValue('D' . $row, $item->proposal->dosenKetua->name ?? 'N/A');
            $sheet->setCellValue('E' . $row, $item->total_realisasi);
            $sheet->setCellValue('F' . $row, $item->status_verifikasi);
            $sheet->setCellValue('G' . $row, $item->verified_at ? $item->verified_at->format('d/m/Y H:i') : 'N/A');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_keuangan_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportProgresToExcel()
    {
        $logbooks = MonevLogbook::with(['proposal.dosenKetua'])
            ->orderBy('tanggal', 'desc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Proposal');
        $sheet->setCellValue('C1', 'Ketua');
        $sheet->setCellValue('D1', 'Aktivitas');
        $sheet->setCellValue('E1', 'Tanggal');
        $sheet->setCellValue('F1', 'Progres (%)');
        $sheet->setCellValue('G1', 'Kendala');

        $row = 2;
        foreach ($logbooks as $logbook) {
            $sheet->setCellValue('A' . $row, $logbook->id);
            $sheet->setCellValue('B' . $row, $logbook->proposal->judul ?? 'N/A');
            $sheet->setCellValue('C' . $row, $logbook->proposal->dosenKetua->name ?? 'N/A');
            $sheet->setCellValue('D' . $row, $logbook->aktivitas);
            $sheet->setCellValue('E' . $row, $logbook->tanggal ? $logbook->tanggal->format('d/m/Y') : 'N/A');
            $sheet->setCellValue('F' . $row, $logbook->progres_persen);
            $sheet->setCellValue('G' . $row, $logbook->kendala ?: 'N/A');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_progres_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportLuaranToExcel()
    {
        $luarans = Luaran::with(['proposal.dosenKetua'])
            ->orderBy('created_at', 'desc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Proposal');
        $sheet->setCellValue('C1', 'Jenis');
        $sheet->setCellValue('D1', 'Judul');
        $sheet->setCellValue('E1', 'Tahun');
        $sheet->setCellValue('F1', 'Status Verifikasi');
        $sheet->setCellValue('G1', 'Keterangan');

        $row = 2;
        foreach ($luarans as $luaran) {
            $sheet->setCellValue('A' . $row, $luaran->id);
            $sheet->setCellValue('B' . $row, $luaran->proposal->judul ?? 'N/A');
            $sheet->setCellValue('C' . $row, str_replace('_', ' ', ucfirst($luaran->jenis)));
            $sheet->setCellValue('D' . $row, $luaran->judul);
            $sheet->setCellValue('E' . $row, $luaran->tahun);
            $sheet->setCellValue('F' . $row, $luaran->status_verifikasi);
            $sheet->setCellValue('G' . $row, $luaran->keterangan ?? 'N/A');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_luaran_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportSingleLuaranToPdf(Luaran $luaran)
    {
        $luaran->load(['proposal.dosenKetua']);

        $pdf = Pdf::loadView('report.luaran_single_pdf', compact('luaran'));
        return $pdf->download('luaran_'.$luaran->id.'_detail.pdf');
    }

    public function exportSingleLuaranToExcel(Luaran $luaran)
    {
        $luaran->load(['proposal.dosenKetua']);

        $singleLuaran = [$luaran]; // Array dengan satu luaran

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Proposal');
        $sheet->setCellValue('C1', 'Jenis');
        $sheet->setCellValue('D1', 'Judul');
        $sheet->setCellValue('E1', 'Tahun');
        $sheet->setCellValue('F1', 'Status Verifikasi');
        $sheet->setCellValue('G1', 'Keterangan');

        $row = 2;
        foreach ($singleLuaran as $l) {
            $sheet->setCellValue('A' . $row, $l->id);
            $sheet->setCellValue('B' . $row, $l->proposal->judul ?? 'N/A');
            $sheet->setCellValue('C' . $row, str_replace('_', ' ', ucfirst($l->jenis)));
            $sheet->setCellValue('D' . $row, $l->judul);
            $sheet->setCellValue('E' . $row, $l->tahun);
            $sheet->setCellValue('F' . $row, $l->status_verifikasi);
            $sheet->setCellValue('G' . $row, $l->keterangan ?: 'N/A');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'luaran_'.$luaran->id.'_detail_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function exportRekonsiliasiToExcel()
    {
        $proposals = Proposal::with(['dosenKetua', 'skemaHibah'])
            ->whereIn('status', ['selesai', 'arsip']) // Hanya menampilkan proposal yang selesai
            ->get();

        $spj = Spj::with(['proposal.dosenKetua', 'kontrak'])
            ->get();

        $luarans = Luaran::with(['proposal.dosenKetua'])
            ->get();

        $logbooks = MonevLogbook::with(['proposal.dosenKetua'])
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Rekonsiliasi Laporan');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        // Proposal Section
        $row = 3;
        $sheet->setCellValue('A' . $row, 'Laporan Proposal');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'Kode');
        $sheet->setCellValue('B' . $row, 'Judul');
        $sheet->setCellValue('C' . $row, 'Ketua');
        $sheet->setCellValue('D' . $row, 'Skema');
        $sheet->setCellValue('E' . $row, 'Status');
        $row++;

        foreach ($proposals as $proposal) {
            $sheet->setCellValue('A' . $row, $proposal->kode);
            $sheet->setCellValue('B' . $row, $proposal->judul);
            $sheet->setCellValue('C' . $row, $proposal->dosenKetua->name ?? 'N/A');
            $sheet->setCellValue('D' . $row, $proposal->skemaHibah->nama_skema ?? 'N/A');
            $sheet->setCellValue('E' . $row, $proposal->status);
            $row++;
        }

        $row++;

        // SPJ/Keuangan Section
        $sheet->setCellValue('A' . $row, 'Laporan Keuangan');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'ID SPJ');
        $sheet->setCellValue('B' . $row, 'Proposal');
        $sheet->setCellValue('C' . $row, 'Total Realisasi');
        $sheet->setCellValue('D' . $row, 'Status');
        $row++;

        foreach ($spj as $item) {
            $sheet->setCellValue('A' . $row, $item->id);
            $sheet->setCellValue('B' . $row, $item->proposal->judul ?? 'N/A');
            $sheet->setCellValue('C' . $row, $item->total_realisasi);
            $sheet->setCellValue('D' . $row, $item->status_verifikasi);
            $row++;
        }

        $row++;

        // Luaran Section
        $sheet->setCellValue('A' . $row, 'Laporan Luaran');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'Jenis');
        $sheet->setCellValue('B' . $row, 'Judul');
        $sheet->setCellValue('C' . $row, 'Tahun');
        $sheet->setCellValue('D' . $row, 'Status');
        $row++;

        foreach ($luarans as $luaran) {
            $sheet->setCellValue('A' . $row, str_replace('_', ' ', ucfirst($luaran->jenis)));
            $sheet->setCellValue('B' . $row, $luaran->judul);
            $sheet->setCellValue('C' . $row, $luaran->tahun);
            $sheet->setCellValue('D' . $row, $luaran->status_verifikasi);
            $row++;
        }

        $row++;

        // Logbook/Progres Section
        $sheet->setCellValue('A' . $row, 'Laporan Progres');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'Aktivitas');
        $sheet->setCellValue('B' . $row, 'Tanggal');
        $sheet->setCellValue('C' . $row, 'Progres (%)');
        $row++;

        foreach ($logbooks as $logbook) {
            $sheet->setCellValue('A' . $row, $logbook->aktivitas);
            $sheet->setCellValue('B' . $row, $logbook->tanggal ? $logbook->tanggal->format('d/m/Y') : 'N/A');
            $sheet->setCellValue('C' . $row, $logbook->progres_persen);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_rekonsiliasi_' . date('Y-m-d') . '.xlsx';

        ob_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }


}