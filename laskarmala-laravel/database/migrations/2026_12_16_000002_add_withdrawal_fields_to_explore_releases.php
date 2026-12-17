<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('explore_releases', function (Blueprint $table): void {
            $table->timestamp('withdrawn_at')->nullable()->index();
            $table->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('withdrawal_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('explore_releases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('withdrawn_by');
            $table->dropIndex(['withdrawn_at']);
            $table->dropColumn(['withdrawn_at', 'withdrawal_reason']);
        });
    }
};
