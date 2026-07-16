<?php

declare(strict_types=1);

namespace GM;

use RuntimeException;

final class Publisher
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly MenuRepository $menus,
    ) {
    }

    public function publishLocal(array $project): array
    {
        if (!$this->projects->isAllowedLocalDirectory((string) $project['local_directory'])) {
            throw new RuntimeException('O diretorio local deixou de existir ou nao e permitido.');
        }

        $build = $this->menus->build($project, true);
        $content = $this->encode($build);
        $target = rtrim((string) $project['local_directory'], DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.gm_config('menu_filename', 'menu.bin');
        $this->writeTarget($target, $content);
        $this->menus->commitVersion((string) $project['id'], (int) $build['version']);
        $this->archive($project, $build);
        $this->projects->markPublished((string) $project['id'], 'local', (string) $build['checksum']);

        return ['target' => $target, 'build' => $build];
    }

    public function testRemote(array $project): string
    {
        $ftp = $this->connect($project);
        $directory = $this->ensureRemoteDirectory($ftp, (string) $project['remote_directory'], false);
        ftp_close($ftp);

        return $directory;
    }

    public function publishRemote(array $project): array
    {
        $build = $this->menus->build($project, true);
        $content = $this->encode($build);
        $ftp = $this->connect($project);

        try {
            $directory = $this->ensureRemoteDirectory($ftp, (string) $project['remote_directory'], true);
            $remoteFile = rtrim($directory, '/').'/'.gm_config('menu_filename', 'menu.bin');
            $stream = fopen('php://temp', 'r+');
            if ($stream === false) {
                throw new RuntimeException('Nao foi possivel preparar o arquivo para envio.');
            }
            fwrite($stream, $content);
            rewind($stream);
            $uploaded = ftp_fput($ftp, $remoteFile, $stream, FTP_BINARY);
            fclose($stream);
            if (!$uploaded) {
                throw new RuntimeException('O FTP recusou o envio do menu.bin.');
            }
        } finally {
            ftp_close($ftp);
        }

        $this->menus->commitVersion((string) $project['id'], (int) $build['version']);
        $this->archive($project, $build);
        $this->projects->markPublished((string) $project['id'], 'remote', (string) $build['checksum']);

        return ['target' => $remoteFile, 'build' => $build];
    }

    public function preview(array $project): array
    {
        return $this->menus->build($project, false);
    }

    public function history(string $projectId): array
    {
        $directory = rtrim((string) gm_config('data_path'), '/').'/history/'.$projectId;
        if (!is_dir($directory)) {
            return [];
        }

        $files = glob($directory.'/*.bin') ?: [];
        rsort($files, SORT_STRING);

        return array_map(static function (string $file): array {
            $data = json_decode((string) file_get_contents($file), true);

            return [
                'filename' => basename($file),
                'version' => (int) ($data['version'] ?? 0),
                'generated_at' => $data['generated_at'] ?? null,
                'checksum' => $data['checksum'] ?? '',
                'size' => filesize($file) ?: 0,
            ];
        }, array_slice($files, 0, 20));
    }

    private function connect(array $project): \FTP\Connection
    {
        if (trim((string) $project['remote_host']) === '') {
            throw new RuntimeException('Configure o servidor remoto do projeto.');
        }
        if (!function_exists('ftp_connect')) {
            throw new RuntimeException('A extensao FTP do PHP nao esta habilitada.');
        }

        $protocol = (string) $project['remote_protocol'];
        $ftp = $protocol === 'ftps'
            ? @ftp_ssl_connect((string) $project['remote_host'], (int) $project['remote_port'], 15)
            : @ftp_connect((string) $project['remote_host'], (int) $project['remote_port'], 15);
        if ($ftp === false) {
            throw new RuntimeException('Nao foi possivel conectar ao servidor FTP.');
        }

        $logged = @ftp_login($ftp, (string) $project['remote_username'], $this->projects->remotePassword($project));
        if (!$logged) {
            ftp_close($ftp);
            throw new RuntimeException('Usuario ou senha FTP recusados.');
        }
        if (!empty($project['remote_passive']) && !@ftp_pasv($ftp, true)) {
            ftp_close($ftp);
            throw new RuntimeException('Nao foi possivel ativar o modo passivo no FTP.');
        }

        return $ftp;
    }

    private function ensureRemoteDirectory(\FTP\Connection $ftp, string $path, bool $create): string
    {
        $path = '/'.trim(str_replace('\\', '/', $path), '/');
        $current = ftp_pwd($ftp) ?: '/';
        if (@ftp_chdir($ftp, $path)) {
            @ftp_chdir($ftp, $current);

            return $path;
        }
        if (!$create) {
            ftp_close($ftp);
            throw new RuntimeException('Diretorio remoto nao encontrado: '.$path);
        }

        $cursor = '';
        foreach (array_filter(explode('/', $path), 'strlen') as $part) {
            $cursor .= '/'.$part;
            if (!@ftp_chdir($ftp, $cursor) && !@ftp_mkdir($ftp, $cursor)) {
                throw new RuntimeException('Nao foi possivel criar o diretorio remoto '.$cursor.'.');
            }
        }
        @ftp_chdir($ftp, $current);

        return $path;
    }

    private function writeTarget(string $target, string $content): void
    {
        $directory = dirname($target);
        if (is_writable($directory)) {
            $temporary = tempnam($directory, '.menu-');
            if ($temporary === false || file_put_contents($temporary, $content, LOCK_EX) === false || !rename($temporary, $target)) {
                if (isset($temporary) && is_file($temporary)) {
                    unlink($temporary);
                }
                throw new RuntimeException('Nao foi possivel publicar o menu.bin no projeto local.');
            }
            chmod($target, 0664);

            return;
        }

        if (is_file($target) && is_writable($target) && file_put_contents($target, $content, LOCK_EX) !== false) {
            return;
        }

        throw new RuntimeException('Sem permissao de escrita em '.$target.'. Prepare o arquivo ou conceda acesso ao usuario www-data.');
    }

    private function archive(array $project, array $build): void
    {
        $store = new JsonStore((string) gm_config('data_path'));
        $filename = 'history/'.$project['id'].'/'.date('Ymd-His').'-v'.$build['version'].'.bin';
        $store->write($filename, $build);
    }

    private function encode(array $build): string
    {
        return json_encode($build, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    }
}
