<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add subtotal as generated column using raw SQL
        DB::statement('ALTER TABLE rab_proposal ADD COLUMN subtotal DECIMAL(16,2) AS (qty * harga_satuan) STORED');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE rab_proposal DROP COLUMN subtotal');
    }
};