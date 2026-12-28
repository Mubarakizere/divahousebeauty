<?php

use App\Models\SiteVisit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SiteVisit::ensureTable();
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
