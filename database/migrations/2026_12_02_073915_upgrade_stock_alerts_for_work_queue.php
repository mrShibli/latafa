<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('name')->nullable()->after('user_id');
            $table->string('locale', 5)->default('bn')->after('phone');
            $table->string('status', 20)->default('waiting')->after('locale');
            $table->string('source', 20)->default('storefront')->after('status');
            $table->string('note')->nullable()->after('source');
            $table->timestamp('email_sent_at')->nullable()->after('notified_at');
            $table->timestamp('whatsapp_done_at')->nullable()->after('email_sent_at');
            $table->timestamp('done_at')->nullable()->after('whatsapp_done_at');
            $table->foreignId('handled_by')->nullable()->after('done_at')->constrained('users')->nullOnDelete();
            $table->timestamp('unsubscribed_at')->nullable()->after('handled_by');
            $table->string('token', 64)->nullable()->after('unsubscribed_at');

            $table->index(['status', 'product_id']);
        });

        $this->removeDuplicatePhones();

        DB::table('stock_alerts')->orderBy('id')->each(function (object $alert): void {
            $inStock = DB::table('products')->where('id', $alert->product_id)->value('in_stock');

            DB::table('stock_alerts')->where('id', $alert->id)->update([
                'token' => Str::random(48),
                'status' => $alert->notified ? 'done' : ($inStock ? 'ready' : 'waiting'),
                'done_at' => $alert->notified ? ($alert->notified_at ?? now()) : null,
            ]);
        });

        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->unique('token');
            $table->unique(['product_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::table('stock_alerts', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'phone']);
            $table->dropUnique(['token']);
            $table->dropIndex(['status', 'product_id']);
            $table->dropConstrainedForeignId('handled_by');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['name', 'locale', 'status', 'source', 'note', 'email_sent_at', 'whatsapp_done_at', 'done_at', 'unsubscribed_at', 'token']);
        });
    }

    /**
     * Keeps the newest alert per product and phone before the unique rule is added.
     */
    protected function removeDuplicatePhones(): void
    {
        DB::table('stock_alerts')
            ->whereNotNull('phone')
            ->select('product_id', 'phone', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as total'))
            ->groupBy('product_id', 'phone')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(fn (object $group) => DB::table('stock_alerts')
                ->where('product_id', $group->product_id)
                ->where('phone', $group->phone)
                ->where('id', '!=', $group->keep_id)
                ->delete());
    }
};
