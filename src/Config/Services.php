<?php

/**
 * This file is part of Blitz PHP framework - Database Layer.
 *
 * (c) 2022 Dimitri Sitchet Tomkeu <devcode.dst@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace BlitzPHP\Database\Config;

use BlitzPHP\Container\Services as BaseServices;
use BlitzPHP\Contracts\Database\BuilderInterface;
use BlitzPHP\Contracts\Database\ConnectionInterface;
use BlitzPHP\Database\Builder\BaseBuilder;
use BlitzPHP\Database\Connection\BaseConnection;
use BlitzPHP\Database\DatabaseManager;
use Dimtrovich\DbDumper\Exporter;
use Dimtrovich\DbDumper\Importer;
use InvalidArgumentException;
use PDO;

/**
 * Services de base de données
 */
class Services extends BaseServices
{
    /**
     * Instance du gestionnaire de base de données
     */
    protected static ?DatabaseManager $manager = null;

    /**
     * Récupère le gestionnaire de base de données
     */
    public static function dbManager(): DatabaseManager
    {
        if (static::$manager === null) {
            static::$manager = new DatabaseManager(static::logger(), static::event());
        }

        return static::$manager;
    }

    /**
     * Récupère une connexion à la base de données
     *
     * @return BaseConnection
     */
    public static function database(?string $group = null, bool $shared = true): ConnectionInterface
    {
        $connection = static::dbManager()->connect($group, $shared);

        if (! $connection instanceof BaseConnection) {
            throw new InvalidArgumentException('La connexion retournée n\'est pas une instance de BaseConnection');
        }

        return $connection;
    }

    /**
     * Récupère un query builder
     *
     * @return BaseBuilder
     *
     * @deprecated 1.0 use static::database()->table($tablename) instead
     */
    public static function builder(?string $group = null, bool $shared = true): BuilderInterface
    {
        $key = 'builder_' . ($group ?? 'default');

        if ($shared && isset(static::$instances[$key])) {
            return static::$instances[$key];
        }

        $builder = static::dbManager()->builder(static::database($group, $shared));

        if ($shared) {
            static::$instances[$key] = $builder;
        }

        return $builder;
    }

    /**
     * Récupère un exportateur de base de données
     */
    public static function dbExporter(?ConnectionInterface $db = null, array $config = [], bool $shared = true): Exporter
    {
        if ($shared) {
            return static::sharedInstance('dbExporter', $db, $config);
        }

        // Utiliser une connexion non partagée par défaut pour ne pas altérer les attributs PDO globaux (FETCH_MODE, MYSQL_ATTR_USE_BUFFERED_QUERY)
        $db ??= static::database(shared: false);
        $config = $config ?: (array) config('dump', []);

        // Initialiser la connexion si nécessaire
        $db->initialize();
        $db->getConnection()->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return new Exporter($db->getDatabase(), $db->getConnection(), $config);
    }

    /**
     * Récupère un importateur de base de données
     */
    public static function dbImporter(?ConnectionInterface $db = null, array $config = [], bool $shared = true): Importer
    {
        if ($shared) {
            return static::sharedInstance('dbImporter', $db, $config);
        }

        // Utiliser une connexion non partagée par défaut pour ne pas altérer les attributs PDO globaux
        $db ??= static::database(shared: false);
        $config = $config ?: (array) config('dump', []);

        // Initialiser la connexion si nécessaire
        $db->initialize();
        $db->getConnection()->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return new Importer($db->getDatabase(), $db->getConnection(), $config);
    }

    /**
     * Rétablit les connexions à la base de données au début d'une requête en mode worker.
     */
    public static function reconnectForWorkerMode(): void
    {
        static::$manager?->reconnectForWorkerMode();
    }

    /**
     * Nettoie les connexions et transactions non validées en fin de requête en mode worker.
     */
    public static function cleanupForWorkerMode(): void
    {
        static::$manager?->cleanupForWorkerMode();
    }
}
