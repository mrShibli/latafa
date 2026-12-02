<?php

use App\Support\ContactDetails;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('type')->default('contact')->after('id');
            $table->string('email')->nullable()->after('contact');
            $table->string('phone', 20)->nullable()->after('email');
            $table->foreignId('user_id')->nullable()->after('phone')->constrained()->nullOnDelete();
            $table->foreignId('matched_order_id')->nullable()->after('order_id')->constrained('orders')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at')->nullable()->after('assigned_to');
            $table->timestamp('closed_at')->nullable()->after('opened_at');
            $table->timestamp('last_reply_at')->nullable()->after('closed_at');
            $table->index(['type', 'status']);
            $table->index('email');
            $table->index('phone');
        });

        DB::table('contact_messages')->orderBy('id')->each(function (object $row): void {
            $isWholesale = $row->order_id === 'wholesale' || str_starts_with((string) $row->message, '[Wholesale] ');
            $details = ContactDetails::parse((string) $row->contact);

            DB::table('contact_messages')->where('id', $row->id)->update([
                'type' => $isWholesale ? 'wholesale' : 'contact',
                'order_id' => $row->order_id === 'wholesale' ? null : $row->order_id,
                'message' => $isWholesale ? preg_replace('/^\[Wholesale\]\s*/', '', (string) $row->message) : $row->message,
                'email' => $details['email'],
                'phone' => $details['phone'],
                'matched_order_id' => filled($row->order_id) && $row->order_id !== 'wholesale'
                    ? DB::table('orders')->where('number', strtoupper(trim((string) $row->order_id)))->value('id')
                    : null,
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex(['type', 'status']);
            $table->dropIndex(['email']);
            $table->dropIndex(['phone']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('matched_order_id');
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['type', 'email', 'phone', 'opened_at', 'closed_at', 'last_reply_at']);
        });
    }
};
