<?php

/**
 * Kdy se naposledy přepočítalo přiřazení skončených nabídek k produktu (R198). Produkt, který se
 * od té doby změnil, přepočítá denní úklid — historie cen pak neobsahuje vyloučené zboží.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-15
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Přidá sloupec history_assigned_at.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->timestamp('history_assigned_at')->nullable()
                ->comment('UTC; poslední přepočet přiřazení skončených nabídek (R198), null nebo starší než updated_at = přepočítat');
        });
    }

    /**
     * Odstraní sloupec history_assigned_at.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('history_assigned_at');
        });
    }
};
