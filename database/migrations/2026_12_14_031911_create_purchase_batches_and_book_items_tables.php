
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel batch pembelian
        Schema::create('purchase_batches', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->date('purchased_at')->nullable();
            $table->string('supplier')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Tabel setiap eksemplar buku
        Schema::create('book_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('book_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('purchase_batch_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('barcode')->unique();

            $table->string('condition')
                ->default('baru');

            $table->string('status')
                ->default('tersedia');

            $table->string('location')->nullable();

            $table->timestamps();
        });

        // ISBN pada identitas buku utama
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn')->nullable()->unique();
        });

        // Relasi peminjaman ke eksemplar fisik
        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('book_item_id')
                ->nullable()
                ->constrained('book_items')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['book_item_id']);
            $table->dropColumn('book_item_id');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique(['isbn']);
            $table->dropColumn('isbn');
        });

        Schema::dropIfExists('book_items');
        Schema::dropIfExists('purchase_batches');
    }
};
