<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Proposal extends Model
{
    use HasFactory;

    protected $table = 'proposal'; // Specify the actual table name

    protected $fillable = [
        'kode',
        'skema_hibah_id',
        'dosen_ketua_id',
        'judul',
        'ringkasan',
        'bidang',
        'kata_kunci',
        'tgl_usul',
        'status',
        'total_usulan',
        'mitra_required',
        'created_by',
        'updated_by',
        'prodi_id',
    ];

    protected $casts = [
        'tgl_usul' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationship to skema_hibah
    public function skemaHibah()
    {
        return $this->belongsTo(SkemaHibah::class, 'skema_hibah_id');
    }

    // Relationship to dosen ketua (user)
    public function dosenKetua()
    {
        return $this->belongsTo(User::class, 'dosen_ketua_id');
    }

    // Relationship to prodi
    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    // Relationship to jurusan through prodi
    public function jurusan()
    {
        return $this->hasOneThrough(
            Jurusan::class,    // Model yang akhirnya ingin kita dapatkan
            Prodi::class,      // Model perantara
            'jurusan_id',      // Foreign key pada tabel perantara (prodi.jurusan_id) yang mengarah ke jurusan
            'prodi_id'         // Foreign key pada model utama (proposal.prodi_id) yang mengarah ke perantara
        );
    }

    // Relationship to created by user
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relationship to updated by user
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Relationship to proposal_anggota
    public function anggota()
    {
        return $this->hasMany(ProposalAnggota::class, 'proposal_id');
    }

    // Relationship to proposal_mitra
    public function mitra()
    {
        return $this->hasMany(ProposalMitra::class, 'proposal_id');
    }

    // Relationship to rab_proposal
    public function rabItems()
    {
        return $this->hasMany(RabProposal::class, 'proposal_id');
    }

    // Relationship to proposal_status_log table
    public function statusLog()
    {
        return $this->hasMany(ProposalStatusLog::class, 'proposal_id');
    }

    // Relationship to luaran_proposal
    public function luaranProposal()
    {
        return $this->hasMany(LuaranProposal::class, 'proposal_id');
    }

    // Relationship to luaran
    public function luaran()
    {
        return $this->hasMany(Luaran::class, 'proposal_id');
    }

    // Relationship to penugasan_reviewer
    public function penugasanReviewer()
    {
        return $this->hasMany(PenugasanReviewer::class, 'proposal_id');
    }

    // Relationship to proposal_keputusan
    public function keputusan()
    {
        return $this->hasOne(ProposalKeputusan::class, 'proposal_id');
    }

    // Relationship to kontrak
    public function kontrak()
    {
        return $this->hasOne(Kontrak::class, 'proposal_id');
    }

    // Relationship to pencairan
    public function pencairan()
    {
        return $this->hasMany(Pencairan::class, 'proposal_id');
    }

    // Relationship to spj
    public function spj()
    {
        return $this->hasMany(Spj::class, 'proposal_id');
    }

    // Relationship to monev_logbook
    public function monevLogbook()
    {
        return $this->hasMany(MonevLogbook::class, 'proposal_id');
    }

    // Relationship to monev_laporan
    public function monevLaporan()
    {
        return $this->hasMany(MonevLaporan::class, 'proposal_id');
    }

    // Relationship to laporan_monev
    public function laporanMonev()
    {
        return $this->hasMany(LaporanMonev::class, 'proposal_id');
    }

    // Relationship to plagiarism_check
    public function plagiarismCheck()
    {
        return $this->hasMany(PlagiarismCheck::class, 'proposal_id');
    }

    // Relationship to proposal_file
    public function proposalFile()
    {
        return $this->hasMany(ProposalFile::class, 'proposal_id');
    }
    
    // Accessor for status badge class
    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'draft' => 'secondary',
            'submitted' => 'warning',
            'lolos_adm' => 'info',
            'dinilai' => 'primary',
            'diterima' => 'success',
            'ditolak' => 'danger',
            'revisi' => 'warning',
            'arsip' => 'dark',
            default => 'secondary'
        };
    }

    // Accessor for status label
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Menunggu Verifikasi',
            'lolos_adm' => 'Lolos Administrasi',
            'dinilai' => 'Sudah Dinilai',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'revisi' => 'Perlu Revisi',
            'arsip' => 'Arsip',
            default => ucfirst($this->status)
        };
    }
}