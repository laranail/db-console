<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * Teams stub tables. Ship DISABLED (rbac.teams.enabled=false) so the schema
 * is reserved and adopting Teams later is a config flip plus a migrate, not a
 * redesign. Created only when teams are enabled.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Created only when absent, so running this twice, or on a database that already has the table, is safe.
        if (! $this->teamsEnabled()) {
            return;
        }

        if (! $this->schema()->hasTable($this->table('teams'))) {
            $this->schema()->create($this->table('teams'), function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        if (! $this->schema()->hasTable($this->table('team_user'))) {
            $this->schema()->create($this->table('team_user'), function (Blueprint $table): void {
                $table->ulid('team_id');
                $table->string('user_id');
                $table->primary(['team_id', 'user_id']);
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        $this->schema()->dropIfExists($this->table('team_user'));
        $this->schema()->dropIfExists($this->table('teams'));
    }

    private function teamsEnabled(): bool
    {
        return (bool) config('laranail.db-console.rbac.teams.enabled', false);
    }

    private function schema(): Builder
    {
        return Schema::connection((string) config('laranail.db-console.catalog.connection', 'db_console_catalog'));
    }

    private function table(string $name): string
    {
        return ((string) config('laranail.db-console.catalog.prefix', 'db_console_')) . $name;
    }
};
