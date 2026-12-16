<?php

/**
 * Hlídání na e-mail bez hesla (R202): účet, který má jen e-mailovou adresu a hlídané položky —
 * nepřihlašuje se, spravuje se podepsanými odkazy z e-mailu.
 *
 * @author Roman Hlaváček
 *
 * @created 2026-12-16
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Přidá sloupec is_email_only.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_email_only')->default(false)->after('password')->comment('Hlídání na e-mail bez hesla — účet bez přihlášení');
        });
    }

    /**
     * Odebere sloupec is_email_only.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_email_only');
        });
    }
};
