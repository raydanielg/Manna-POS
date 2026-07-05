<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddReturnToSalesStatusEnum extends Migration
{
    public function up()
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');

            DB::statement("CREATE TABLE sales_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                reference VARCHAR(255) NOT NULL UNIQUE,
                customer_id INTEGER,
                sale_date DATE NOT NULL,
                subtotal NUMERIC(15, 2) NOT NULL DEFAULT 0,
                discount NUMERIC(15, 2) NOT NULL DEFAULT 0,
                tax NUMERIC(15, 2) NOT NULL DEFAULT 0,
                total NUMERIC(15, 2) NOT NULL DEFAULT 0,
                paid NUMERIC(15, 2) NOT NULL DEFAULT 0,
                payment_status VARCHAR(255) NOT NULL DEFAULT 'unpaid',
                payment_method VARCHAR(255) NOT NULL DEFAULT 'cash',
                status VARCHAR(255) NOT NULL DEFAULT 'completed',
                notes TEXT,
                created_at DATETIME,
                updated_at DATETIME,
                created_by INTEGER,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
            )");

            DB::statement("INSERT INTO sales_new SELECT * FROM sales");
            DB::statement("DROP TABLE sales");
            DB::statement("ALTER TABLE sales_new RENAME TO sales");

            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::statement("ALTER TABLE `sales` MODIFY `status` ENUM('completed','draft','quotation','cancelled','return') NOT NULL DEFAULT 'completed'");
        }
    }

    public function down()
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');

            DB::statement("CREATE TABLE sales_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                reference VARCHAR(255) NOT NULL UNIQUE,
                customer_id INTEGER,
                sale_date DATE NOT NULL,
                subtotal NUMERIC(15, 2) NOT NULL DEFAULT 0,
                discount NUMERIC(15, 2) NOT NULL DEFAULT 0,
                tax NUMERIC(15, 2) NOT NULL DEFAULT 0,
                total NUMERIC(15, 2) NOT NULL DEFAULT 0,
                paid NUMERIC(15, 2) NOT NULL DEFAULT 0,
                payment_status VARCHAR(255) NOT NULL DEFAULT 'unpaid',
                payment_method VARCHAR(255) NOT NULL DEFAULT 'cash',
                status VARCHAR(255) NOT NULL DEFAULT 'completed',
                notes TEXT,
                created_at DATETIME,
                updated_at DATETIME,
                created_by INTEGER,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
            )");

            DB::statement("INSERT INTO sales_new SELECT * FROM sales");
            DB::statement("DROP TABLE sales");
            DB::statement("ALTER TABLE sales_new RENAME TO sales");

            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::statement("ALTER TABLE `sales` MODIFY `status` ENUM('completed','draft','quotation','cancelled') NOT NULL DEFAULT 'completed'");
        }
    }
}
