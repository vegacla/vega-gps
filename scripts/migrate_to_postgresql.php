<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Container\DB;

class MigrateToPostgreSQL
{
    public static function run(): void
    {
        $db = DB::instance();
        logger('MIGRATION')->debug("Start migration to PostgreSQL");

        $queries = [
            "DROP TABLE IF EXISTS assets;",
            "CREATE TABLE assets (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL,
                description TEXT NOT NULL,
                category_id INTEGER NOT NULL,
                company_id INTEGER NOT NULL,
                photo TEXT,
                method TEXT NOT NULL DEFAULT 'Arriendo',
                last_geofence_id INTEGER NOT NULL DEFAULT 1,
                enabled BOOLEAN NOT NULL,
                battery_percentage INTEGER
            );",

            "DROP TABLE IF EXISTS assets_devices;",
            "CREATE TABLE assets_devices (
                id SERIAL PRIMARY KEY,
                asset_id INTEGER NOT NULL,
                device_id INTEGER NOT NULL,
                start_date TIMESTAMP NOT NULL,
                end_date TIMESTAMP DEFAULT NULL
            );",

            "DROP TABLE IF EXISTS categories;",
            "CREATE TABLE categories (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL
            );",

            "DROP TABLE IF EXISTS companies;",
            "CREATE TABLE companies (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL
            );",

            "DROP TABLE IF EXISTS companies_assets;",
            "CREATE TABLE companies_assets (
                id SERIAL PRIMARY KEY,
                company_id INTEGER NOT NULL,
                asset_id INTEGER NOT NULL
            );",

            "DROP TABLE IF EXISTS companies_categories;",
            "CREATE TABLE companies_categories (
                id SERIAL PRIMARY KEY,
                company_id INTEGER NOT NULL,
                category_id INTEGER NOT NULL
            );",

            "DROP TABLE IF EXISTS companies_geofences;",
            "CREATE TABLE companies_geofences (
                id SERIAL PRIMARY KEY,
                company_id INTEGER NOT NULL,
                geofence_id INTEGER NOT NULL
            );",

            "DROP TABLE IF EXISTS devices;",
            "CREATE TABLE devices (
                id SERIAL PRIMARY KEY,
                number BIGINT NOT NULL,
                name TEXT NOT NULL,
                model TEXT NOT NULL,
                company_id INTEGER NOT NULL,
                enabled BOOLEAN NOT NULL DEFAULT TRUE
            );",

            "DROP TABLE IF EXISTS devices_sims;",
            "CREATE TABLE devices_sims (
                id SERIAL PRIMARY KEY,
                device_id INTEGER NOT NULL,
                sim_id INTEGER NOT NULL,
                start_date TIMESTAMP NOT NULL,
                end_date TIMESTAMP DEFAULT NULL
            );",

            "DROP TABLE IF EXISTS geofences;",
            "CREATE TABLE geofences (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL,
                polygon TEXT DEFAULT NULL,
                type TEXT NOT NULL,
                zoom INTEGER,
                parent_id INTEGER
            );",

            "DROP TABLE IF EXISTS roles;",
            "CREATE TABLE roles (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL,
                abilities TEXT
            );",

            "DROP TABLE IF EXISTS sims;",
            "CREATE TABLE sims (
                id SERIAL PRIMARY KEY,
                number TEXT NOT NULL,
                provider TEXT NOT NULL,
                imei TEXT NOT NULL,
                pin TEXT,
                puk TEXT,
                enabled BOOLEAN NOT NULL DEFAULT TRUE
            );",

            "DROP TABLE IF EXISTS tracking_history;",
            "CREATE TABLE tracking_history (
                id SERIAL PRIMARY KEY,
                asset_id INTEGER NOT NULL,
                current_location_id INTEGER NOT NULL,
                previous_location_id INTEGER NOT NULL,
                latitude DOUBLE PRECISION NOT NULL,
                longitude DOUBLE PRECISION NOT NULL,
                track_time TIMESTAMP NOT NULL,
                battery_percentage INTEGER NOT NULL DEFAULT 0
            );",

            "DROP TABLE IF EXISTS users;",
            "CREATE TABLE users (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                password TEXT NOT NULL,
                role_id INTEGER NOT NULL,
                company_id INTEGER NOT NULL
            );"
        ];

        try {
            $tx = $db->beginTransaction(); // Iniciar transacción

            foreach ($queries as $query) {
                $db->exec($query);
            }

            $sqliteDbPath = __DIR__ . '/../src/Storage/vega_gps.db';
            $sqlite = new \PDO("sqlite:" . $sqliteDbPath);

            $tables = [
                'assets', 'assets_devices', 'categories', 'companies', 'companies_assets',
                'companies_categories', 'companies_geofences', 'devices', 'devices_sims',
                'geofences', 'roles', 'sims', 'tracking_history', 'users'
            ];

            // Transformar el campo 'enabled' de SQLite (int) a PostgreSQL (boolean)
            foreach ($tables as $table) {
                $stmt = $sqlite->query("SELECT * FROM $table");
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

                if (!empty($rows)) {
                    $columns = array_keys($rows[0]);
                    $columnsList = implode(", ", $columns);

                    // Convertir marcas de tiempo Unix a formato timestamp para columnas específicas
                    foreach ($rows as $row) {
                        $values = array_map(function ($value, $column) use ($table) {
                            if (is_null($value) || $value === '') {
                                return 'NULL';
                            } elseif (is_string($value)) {
                                return "'" . str_replace("'", "''", $value) . "'";
                            } elseif (in_array($column, ['enabled']) && ($value === 1 || $value === 0)) {
                                // Convertir 1/0 a true/false para PostgreSQL
                                return $value === 1 ? 'TRUE' : 'FALSE';
                            } elseif (in_array($column, ['start_date', 'end_date', 'track_time']) && is_numeric($value)) {
                                // Convertir marcas de tiempo Unix a formato timestamp
                                return "TO_TIMESTAMP($value)";
                            } else {
                                return $value;
                            }
                        }, array_values($row), array_keys($row));

                        $valuesList = implode(", ", $values);
                        $insertQuery = "INSERT INTO $table ($columnsList) VALUES ($valuesList)";
                        $db->exec($insertQuery);
                    }
                }
            }

            $tx->commit(); // Confirmar transacción
            logger('MIGRATION')->debug("Migration completed successfully.");
        } catch (\Throwable $e) {
            $tx->rollBack(); // Revertir transacción en caso de error
            logger('MIGRATION')->error("Migration failed: " . $e->getMessage());
            throw $e; // Re-lanzar la excepción
        }
    }
}

MigrateToPostgreSQL::run();
