<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Query Builder includes soft-deleted companies. Check before any schema changes.
        if (Schema::hasColumn('companies', 'support_manager_id')
            && DB::table('companies')->whereNotNull('support_manager_id')->exists()) {
            throw new RuntimeException('Оновлення зупинено: є companies.support_manager_id, включно з видаленими компаніями. Старі призначення не переносяться автоматично.');
        }

        if (! Schema::hasTable('company_support_assignments')) {
            Schema::create('company_support_assignments', function (Blueprint $table) {
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('support_topic_id')->constrained('support_topics')->restrictOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['company_id', 'support_topic_id', 'user_id'], 'csa_company_topic_user_unique');
                $table->index(['user_id', 'company_id'], 'csa_user_company_index');
                $table->index('support_topic_id', 'csa_topic_index');
            });
        }

        if (Schema::hasColumn('companies', 'support_manager_id')) {
            if (DB::getDriverName() === 'mysql') {
                // One ALTER avoids a partially removed FK/index on MySQL 5.7.
                $table = DB::getQueryGrammar()->wrapTable('companies');
                $prefix = DB::getTablePrefix();
                $foreign = DB::getQueryGrammar()->wrap($prefix.'companies_support_manager_id_foreign');
                $index = DB::getQueryGrammar()->wrap($prefix.'companies_support_manager_id_index');
                DB::statement("ALTER TABLE $table DROP FOREIGN KEY $foreign, DROP INDEX $index, DROP COLUMN support_manager_id");
            } else {
                Schema::table('companies', function (Blueprint $table) {
                    $table->dropIndex('companies_support_manager_id_index');
                });
                Schema::table('companies', function (Blueprint $table) {
                    $table->dropColumn('support_manager_id');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_support_assignments')
            && DB::table('company_support_assignments')->exists()) {
            throw new RuntimeException('Rollback зупинено: company_support_assignments містить призначення. Відкат до одного відповідального втратить дані.');
        }

        if (! Schema::hasColumn('companies', 'support_manager_id')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->foreignId('support_manager_id')->nullable()->index()
                    ->constrained('users')->nullOnDelete();
            });
        }
        Schema::dropIfExists('company_support_assignments');
    }
};