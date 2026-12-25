"""One-time conversion of the supplied SQL schema (never imports customer data).

The generated migration is committed source; this script is not needed to run Laravel.
"""
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
sql = (root.parent / 'adityaloot.sql').read_text(encoding='utf-8')
tables = re.findall(r'CREATE TABLE `([^`]+)`\s*\((.*?)\) ENGINE', sql, re.S)
lines = ["<?php", "", "use Illuminate\\Database\\Migrations\\Migration;",
         "use Illuminate\\Database\\Schema\\Blueprint;", "use Illuminate\\Support\\Facades\\Schema;", "",
         "return new class extends Migration", "{", "    public function up(): void", "    {"]
defaults = {'users': {'role': 'User', 'acc_ban': 'off', 'acc_lock': 0, 'is_otp': 'NO',
                    'whatsapp_alert': 'NO', 'email_alert': 'NO', 'otp_status': 'Off',
                    'payment_theme': 'theme_default'}, 'orders': {'status': 'PENDING'},
            'support_tickets': {'status': 'Open'}, 'payout_requests': {'status': 'Pending'},
            'payment_links': {'expiry_seconds': 7200}}
required = {'users': ['name', 'mobile', 'password', 'email', 'user_token'],
            'orders': ['order_id', 'user_id', 'amount', 'status'],
            'payment_links': ['link_token', 'order_id']}
for name, body in tables:
    lines += [f"        Schema::create('{name}', function (Blueprint $table) {{"]
    for col, decl in re.findall(r'^\s*`([^`]+)`\s+([^\n]+)', body, re.M):
        if col in ('id', 'sl'):
            expr = f"$table->id('{col}')"
        elif col in ('amount',):
            expr = f"$table->decimal('{col}', 14, 2)"
        elif col == 'user_id' or (name == 'settlement' and col == 'userid'):
            expr = f"$table->unsignedBigInteger('{col}')"
        elif col in ('order_id', 'user_token', 'utr', 'UTR'):
            expr = f"$table->string('{col}', 255)"
        elif re.match(r'(tinyint|int|bigint)', decl):
            expr = f"$table->integer('{col}')"
        elif decl.startswith(('datetime', 'timestamp')):
            expr = f"$table->dateTime('{col}')"
        elif decl.startswith('date '):
            expr = f"$table->date('{col}')"
        elif decl.startswith(('text', 'mediumtext', 'longtext')):
            expr = f"$table->text('{col}')"
        else:
            size = re.match(r'varchar\((\d+)\)', decl)
            expr = f"$table->string('{col}', {size[1] if size else 255})"
        if col not in ('id', 'sl'):
            default = defaults.get(name, {}).get(col)
            if name == 'users' and col.endswith('_connected'):
                default = 'No'
            if default is not None:
                expr += f"->default({repr(default)})"
            elif col not in required.get(name, []):
                expr += '->nullable()'
        lines.append('            ' + expr + ';')
    if name == 'users':
        lines += ["            $table->rememberToken();", "            $table->timestamp('email_verified_at')->nullable();",
                  "            $table->decimal('wallet', 14, 2)->default(0);", "            $table->string('plan')->nullable();",
                  "            $table->string('callback_secret', 64)->nullable();",
                  "            $table->unique('mobile');", "            $table->unique('email');", "            $table->unique('user_token');"]
    if name == 'orders':
        lines += ["            $table->unsignedBigInteger('gateway_id')->nullable();",
                  "            $table->string('payee_vpa')->nullable();", "            $table->string('submitted_utr', 64)->nullable();",
                  "            $table->unique(['user_id', 'order_id']);", "            $table->index(['user_id', 'status', 'create_date']);"]
    if name == 'payment_links':
        lines += ["            $table->unsignedBigInteger('order_record_id')->nullable()->unique();",
                  "            $table->unique('link_token');"]
    if name in ['support_tickets', 'payout_requests', 'reports', 'audit_logs']:
        lines.append("            $table->index('user_id');")
    if name == 'ticket_replies':
        lines.append("            $table->index('ticket_id');")
    lines += ["        });", ""]
lines += ["    }", "", "    public function down(): void", "    {"]
lines += [f"        Schema::dropIfExists('{name}');" for name, _ in reversed(tables)]
lines += ["    }", "};", ""]
(root / 'database/migrations/2026_10_18_000100_create_payment_platform_tables.php').write_text('\n'.join(lines), encoding='utf8')
print(f'Generated schema for {len(tables)} legacy tables, without any INSERT data.')
