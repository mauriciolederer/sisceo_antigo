<?php

class BackupManager {
    protected $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Gera um dump SQL do banco de dados e retorna o caminho do arquivo ZIP temporário.
     */
    public function generateDatabaseBackup() {
        set_time_limit(600);
        $tables = [];
        $result = $this->pdo->query("SHOW TABLES");
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        $sql = "-- SisCEO Backup\n";
        $sql .= "-- Gerado em: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n";

        foreach ($tables as $table) {
            // Estrutura
            $stmt = $this->pdo->query("SHOW CREATE TABLE `$table` ");
            $row = $stmt->fetch(PDO::FETCH_NUM);
            $sql .= "\n\n" . $row[1] . ";\n\n";

            // Dados
            $stmt = $this->pdo->query("SELECT * FROM `$table` ");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $sql .= "INSERT INTO `$table` VALUES(";
                $values = [];
                foreach ($row as $val) {
                    if (is_null($val)) {
                        $values[] = "NULL";
                    } else {
                        $values[] = $this->pdo->quote($val);
                    }
                }
                $sql .= implode(", ", $values);
                $sql .= ");\n";
            }
        }

        $sql .= "\nSET FOREIGN_KEY_CHECKS=1;";

        $tempSqlFile = tempnam(sys_get_temp_dir(), 'sql_');
        file_put_contents($tempSqlFile, $sql);

        $zipFile = tempnam(sys_get_temp_dir(), 'db_zip_');
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            $zip->addFile($tempSqlFile, 'sisceo_backup_' . date('Ymd_His') . '.sql');
            $zip->close();
        }

        @unlink($tempSqlFile);
        return $zipFile;
    }

    /**
     * Gera um arquivo ZIP contendo todo o sistema e retorna o caminho do arquivo temporário.
     */
    public function generateSystemBackup($rootPath) {
        set_time_limit(900); // 15 minutos
        $zipFile = tempnam(sys_get_temp_dir(), 'sys_zip_');
        
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            throw new Exception("Não foi possível criar o arquivo ZIP.");
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $exclude = ['.git', 'backups', 'node_modules', '.gemini'];

        foreach ($files as $name => $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($rootPath) + 1);

                // Verificar se deve excluir
                $shouldExclude = false;
                foreach ($exclude as $ex) {
                    if (strpos($relativePath, $ex) === 0 || strpos($relativePath, DIRECTORY_SEPARATOR . $ex) !== false) {
                        $shouldExclude = true;
                        break;
                    }
                }

                if ($shouldExclude) continue;

                $zip->addFile($filePath, $relativePath);
            }
        }

        $zip->close();
        return $zipFile;
    }
}
