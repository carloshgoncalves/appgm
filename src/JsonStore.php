<?php

declare(strict_types=1);

namespace GM;

use RuntimeException;

final class JsonStore
{
    public function __construct(private readonly string $basePath)
    {
    }

    public function read(string $relativePath, array $default = []): array
    {
        $path = $this->path($relativePath);
        if (!is_file($path)) {
            return $default;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Nao foi possivel ler o arquivo de configuracao.');
        }

        $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : $default;
    }

    public function write(string $relativePath, array $data): void
    {
        $path = $this->path($relativePath);
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Nao foi possivel criar o diretorio de configuracao.');
        }

        $temporary = tempnam($directory, '.gm-');
        if ($temporary === false) {
            throw new RuntimeException('Nao foi possivel iniciar a gravacao do arquivo.');
        }

        try {
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
            if (file_put_contents($temporary, $json, LOCK_EX) === false) {
                throw new RuntimeException('Nao foi possivel gravar o arquivo de configuracao.');
            }
            chmod($temporary, 0660);
            if (!rename($temporary, $path)) {
                throw new RuntimeException('Nao foi possivel concluir a gravacao do arquivo.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    public function absolutePath(string $relativePath): string
    {
        return $this->path($relativePath);
    }

    private function path(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', trim($relativePath, '/'));
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            throw new RuntimeException('Caminho de configuracao invalido.');
        }

        return rtrim($this->basePath, '/').'/'.$relativePath;
    }
}
