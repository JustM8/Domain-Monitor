<?php
// Isolated MySQL 5.7 check. Never reads .env or connects to the portal database.
require dirname(__DIR__).'/vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;

$admin = new PDO('mysql:host=127.0.0.1;port=33928;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
$version = $admin->query('select version()')->fetchColumn();
if (!str_starts_with($version, '5.7.')) {
    throw new RuntimeException('Requires isolated MySQL 5.7 on 127.0.0.1:33928.');
}
$name = 'company_support_qa_'.bin2hex(random_bytes(5));
$admin->exec("CREATE DATABASE $name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$checks = 0;
function check(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
}
function rejected(callable $operation, string $description): void {
    try { $operation(); } catch (Throwable $e) {
        check(true, $description);
        return;
    }
    throw new RuntimeException('Expected refusal: '.$description);
}
$capsule = null;
try {
    $capsule = new Capsule;
    $capsule->addConnection(['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 33928,
        'database' => $name, 'username' => 'root', 'password' => '', 'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci', 'prefix' => '']);
    Facade::setFacadeApplication($capsule->getContainer());
    DB::swap($capsule->getDatabaseManager());
    Schema::swap($capsule->getConnection()->getSchemaBuilder());
    DB::statement('CREATE TABLE users (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB');
    DB::statement('CREATE TABLE support_topics (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB');
    DB::statement('CREATE TABLE companies (id BIGINT UNSIGNED PRIMARY KEY, name VARCHAR(255), deleted_at TIMESTAMP NULL) ENGINE=InnoDB');
    DB::statement('CREATE TABLE sites (id BIGINT UNSIGNED PRIMARY KEY, company_id BIGINT UNSIGNED, FOREIGN KEY (company_id) REFERENCES companies(id)) ENGINE=InnoDB');
    (require __DIR__.'/../database/migrations/2026_10_12_000001_add_support_manager_id_to_companies_table.php')->up();
    DB::table('users')->insert([['id' => 1], ['id' => 2]]);
    DB::table('support_topics')->insert([['id' => 1], ['id' => 2]]);
    DB::table('companies')->insert(['id' => 1, 'name' => 'Preserved company', 'support_manager_id' => 1, 'deleted_at' => '2026-10-01 00:00:00']);
    DB::table('sites')->insert(['id' => 1, 'company_id' => 1]);
    $migration = require __DIR__.'/../database/migrations/2026_10_16_000001_replace_company_support_manager_with_assignments.php';
    try { $migration->up(); throw new LogicException('Guard did not reject'); }
    catch (RuntimeException $e) { check(str_contains($e->getMessage(), 'Оновлення зупинено'), 'Old assignment guard'); }
    check(!Schema::hasTable('company_support_assignments'), 'Guard runs before DDL');
    check(Schema::hasColumn('companies', 'support_manager_id'), 'Old column retained');
    DB::table('companies')->where('id', 1)->update(['support_manager_id' => null, 'deleted_at' => null]);
    $migration->up();
    check(!Schema::hasColumn('companies', 'support_manager_id'), 'Old column removed');
    check(DB::table('companies')->value('name') === 'Preserved company', 'Company retained');
    check((int) DB::table('sites')->value('company_id') === 1, 'Site relation retained');
    $indexes = collect(DB::select('SHOW INDEX FROM company_support_assignments'))->pluck('Key_name')->unique()->all();
    foreach (['csa_company_topic_user_unique', 'csa_user_company_index', 'csa_topic_index'] as $index) {
        check(in_array($index, $indexes), 'Index '.$index);
    }
    $insert = fn ($company, $topic, $user) => DB::table('company_support_assignments')->insert([
        'company_id' => $company, 'support_topic_id' => $topic, 'user_id' => $user]);
    $insert(1, 1, 1); $insert(1, 1, 2); $insert(1, 2, 1);
    check(DB::table('company_support_assignments')->count() === 3, 'Multiple directions/users');
    rejected(fn () => $insert(1, 1, 1), 'Unique triple');
    rejected(fn () => $insert(99, 1, 1), 'Company FK');
    rejected(fn () => $insert(1, 99, 1), 'Topic FK');
    rejected(fn () => $insert(1, 1, 99), 'User FK');
    rejected(fn () => DB::table('users')->where('id', 1)->delete(), 'User RESTRICT');
    rejected(fn () => DB::table('support_topics')->where('id', 1)->delete(), 'Topic RESTRICT');
    try { $migration->down(); throw new LogicException('Rollback guard did not reject'); }
    catch (RuntimeException $e) { check(str_contains($e->getMessage(), 'Rollback зупинено'), 'Rollback guard'); }
    check(DB::table('company_support_assignments')->count() === 3, 'Rollback retains data');
    DB::table('sites')->delete();
    DB::table('companies')->where('id', 1)->delete();
    check(DB::table('company_support_assignments')->count() === 0, 'Hard company delete CASCADE');
    $migration->down();
    check(Schema::hasColumn('companies', 'support_manager_id') && !Schema::hasTable('company_support_assignments'), 'Empty rollback');
    $migration->up();
    $migration->up();
    check(Schema::hasTable('company_support_assignments'), 'Repeat up');
    echo "PASS: MySQL $version; $checks isolated migration/constraint checks.\n";
} finally {
    $capsule?->getConnection()->disconnect();
    $admin->exec("DROP DATABASE $name");
}