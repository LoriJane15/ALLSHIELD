<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ORIGINAL_STATUSES = ['Not-Started', 'On-going', 'Completed'];

    public function up(): void
    {
        $this->setAllowedStatuses([...self::ORIGINAL_STATUSES, 'not_completed']);

        Schema::table('fr_program_statuses', function (Blueprint $table): void {
            $table->text('non_completion_reason')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('fr_program_statuses')->where('reintegration_status', 'not_completed')
            ->orWhereNotNull('non_completion_reason')->exists()) {
            throw new RuntimeException('Rollback would remove recorded program non-completion data.');
        }

        $this->setAllowedStatuses(self::ORIGINAL_STATUSES);

        Schema::table('fr_program_statuses', function (Blueprint $table): void {
            $table->dropColumn('non_completion_reason');
        });
    }

    private function setAllowedStatuses(array $statuses): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL represents the original Laravel enum as a varchar with a check.
            $allowed = "'".implode("', '", $statuses)."'";

            DB::statement("
                ALTER TABLE fr_program_statuses
                DROP CONSTRAINT fr_program_statuses_reintegration_status_check,
                ADD CONSTRAINT fr_program_statuses_reintegration_status_check
                    CHECK (reintegration_status IN ({$allowed}))
            ");

            return;
        }

        Schema::table('fr_program_statuses', function (Blueprint $table) use ($statuses): void {
            $table->enum('reintegration_status', $statuses)->nullable()->change();
        });
    }
};
