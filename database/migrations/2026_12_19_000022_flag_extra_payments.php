<?php

declare(strict_types=1);

use Naluz\Database\Migrations\Migration;
use Naluz\Database\Schema\Blueprint;
use Naluz\Database\Schema\Schema;

// A customer who starts one wallet, switches to another and approves both has paid twice. The order is credited once;
// the other payment is marked here (`extra_paid_at`) so the admin Payments page can list it for a refund by hand, and
// `extra_resolved_at` says when the admin had dealt with it.
return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->table('payment_attempts', function (Blueprint $t): void {
            $t->timestamp('extra_paid_at')->nullable();
            $t->timestamp('extra_resolved_at')->nullable();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->table('payment_attempts', function (Blueprint $t): void {
            $t->dropColumn('extra_paid_at', 'extra_resolved_at');
        });
    }
};
