<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->changeConstraints(function () {
            $this->verifyOwnership('deals', 'contact_id', 'contacts');
            $this->verifyOwnership('activities', 'deal_id', 'deals');

            $this->addTenantForeignKey('deals', 'contact_id', 'contacts');
            $this->addTenantForeignKey('activities', 'deal_id', 'deals');
        });
    }

    public function down(): void
    {
        $this->changeConstraints(function () {
            $this->dropTenantForeignKey('activities', 'deal_id', 'deals');
            $this->dropTenantForeignKey('deals', 'contact_id', 'contacts');
        });
    }

    private function changeConstraints(Closure $callback): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite rebuilds tables when changing foreign keys. Disable cascades during the rebuild.
            Schema::withoutForeignKeyConstraints(fn () => DB::transaction($callback));

            return;
        }

        $callback();
    }

    private function verifyOwnership(string $child, string $foreignId, string $parent): void
    {
        $hasInvalidLinks = DB::table($child)
            ->leftJoin($parent, "$child.$foreignId", '=', "$parent.id")
            ->where(fn (Builder $query) => $query->whereNull("$parent.id")
                ->orWhereColumn("$child.tenant_id", '<>', "$parent.tenant_id"))
            ->exists();

        if ($hasInvalidLinks) {
            throw new RuntimeException("Some $child rows reference missing or other-tenant $parent rows. Resolve these links before retrying the migration.");
        }
    }

    private function addTenantForeignKey(string $child, string $foreignId, string $parent): void
    {
        if (! Schema::hasIndex($parent, "{$parent}_id_tenant_id_unique", 'unique')) {
            Schema::table($parent, function (Blueprint $table) {
                $table->unique(['id', 'tenant_id']);
            });
        }

        if (! $this->hasTenantForeignKey($child, $foreignId, $parent)) {
            Schema::table($child, function (Blueprint $table) use ($foreignId, $parent) {
                $table->foreign([$foreignId, 'tenant_id'])
                    ->references(['id', 'tenant_id'])->on($parent)->cascadeOnDelete();
            });
        }
    }

    private function dropTenantForeignKey(string $child, string $foreignId, string $parent): void
    {
        if ($this->hasTenantForeignKey($child, $foreignId, $parent)) {
            Schema::table($child, function (Blueprint $table) use ($foreignId) {
                $table->dropForeign([$foreignId, 'tenant_id']);
            });
        }

        if (Schema::hasIndex($parent, "{$parent}_id_tenant_id_unique", 'unique')) {
            Schema::table($parent, function (Blueprint $table) {
                $table->dropUnique(['id', 'tenant_id']);
            });
        }
    }

    private function hasTenantForeignKey(string $child, string $foreignId, string $parent): bool
    {
        return collect(Schema::getForeignKeys($child))->contains(fn (array $foreignKey) => $foreignKey['columns'] === [$foreignId, 'tenant_id']
            && $foreignKey['foreign_table'] === $parent
            && $foreignKey['foreign_columns'] === ['id', 'tenant_id']);
    }
};
