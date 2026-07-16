<?php

declare(strict_types=1);

namespace GM;

use RuntimeException;

final class ProjectRepository
{
    private JsonStore $store;

    public function __construct()
    {
        $this->store = new JsonStore((string) gm_config('data_path'));
    }

    public function all(): array
    {
        $projects = $this->document()['projects'] ?? [];
        usort($projects, static fn (array $a, array $b): int => strcasecmp((string) $a['name'], (string) $b['name']));

        return $projects;
    }

    public function find(string $id): ?array
    {
        foreach ($this->all() as $project) {
            if (hash_equals((string) $project['id'], $id)) {
                return $project;
            }
        }

        return null;
    }

    public function require(string $id): array
    {
        return $this->find($id) ?? throw new RuntimeException('Projeto nao encontrado.');
    }

    public function save(array $input): array
    {
        $document = $this->document();
        $id = trim((string) ($input['id'] ?? ''));
        $existingIndex = null;
        $existing = null;

        foreach ($document['projects'] as $index => $project) {
            if ($id !== '' && hash_equals((string) $project['id'], $id)) {
                $existingIndex = $index;
                $existing = $project;
                break;
            }
        }

        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw new RuntimeException('O nome do projeto deve ter entre 2 e 120 caracteres.');
        }

        $slug = $this->slug((string) ($input['slug'] ?? $name));
        foreach ($document['projects'] as $project) {
            if (($existing === null || $project['id'] !== $existing['id']) && $project['slug'] === $slug) {
                throw new RuntimeException('Ja existe um projeto com esse identificador.');
            }
        }

        $localDirectory = $this->validateLocalDirectory((string) ($input['local_directory'] ?? ''));
        $basePath = $this->validateBasePath((string) ($input['base_path'] ?? '/'.$slug));
        $protocol = (string) ($input['remote_protocol'] ?? 'ftp');
        if (!in_array($protocol, ['ftp', 'ftps'], true)) {
            throw new RuntimeException('Protocolo remoto invalido.');
        }

        $remoteHost = trim((string) ($input['remote_host'] ?? ''));
        $remotePort = (int) ($input['remote_port'] ?? ($protocol === 'ftps' ? 21 : 21));
        if ($remotePort < 1 || $remotePort > 65535) {
            throw new RuntimeException('Porta remota invalida.');
        }

        $password = (string) ($input['remote_password'] ?? '');
        $passwordEncrypted = $password !== ''
            ? Secret::encrypt($password)
            : (string) ($existing['remote_password'] ?? '');

        $now = date(DATE_ATOM);
        $project = [
            'id' => $existing['id'] ?? bin2hex(random_bytes(8)),
            'name' => $name,
            'slug' => $slug,
            'description' => trim((string) ($input['description'] ?? '')),
            'local_directory' => $localDirectory,
            'base_path' => $basePath,
            'remote_protocol' => $protocol,
            'remote_host' => $remoteHost,
            'remote_port' => $remotePort,
            'remote_username' => trim((string) ($input['remote_username'] ?? '')),
            'remote_password' => $passwordEncrypted,
            'remote_directory' => $this->normalizeRemoteDirectory((string) ($input['remote_directory'] ?? '/'.$slug)),
            'remote_passive' => !empty($input['remote_passive']),
            'active' => !empty($input['active']),
            'created_at' => $existing['created_at'] ?? $now,
            'updated_at' => $now,
            'last_local_publish' => $existing['last_local_publish'] ?? null,
            'last_remote_publish' => $existing['last_remote_publish'] ?? null,
            'last_checksum' => $existing['last_checksum'] ?? null,
        ];

        if ($existingIndex === null) {
            $document['projects'][] = $project;
        } else {
            $document['projects'][$existingIndex] = $project;
        }
        $this->store->write('projects.json', $document);

        return $project;
    }

    public function delete(string $id): void
    {
        $document = $this->document();
        $before = count($document['projects']);
        $document['projects'] = array_values(array_filter(
            $document['projects'],
            static fn (array $project): bool => !hash_equals((string) $project['id'], $id)
        ));
        if ($before === count($document['projects'])) {
            throw new RuntimeException('Projeto nao encontrado.');
        }
        $this->store->write('projects.json', $document);

        $menuPath = $this->store->absolutePath('menus/'.$id.'.json');
        if (is_file($menuPath)) {
            unlink($menuPath);
        }
    }

    public function markPublished(string $id, string $channel, string $checksum): void
    {
        $document = $this->document();
        foreach ($document['projects'] as &$project) {
            if (!hash_equals((string) $project['id'], $id)) {
                continue;
            }
            $project[$channel === 'remote' ? 'last_remote_publish' : 'last_local_publish'] = date(DATE_ATOM);
            $project['last_checksum'] = $checksum;
            $project['updated_at'] = date(DATE_ATOM);
        }
        unset($project);
        $this->store->write('projects.json', $document);
    }

    public function remotePassword(array $project): string
    {
        return Secret::decrypt((string) ($project['remote_password'] ?? ''));
    }

    public function isAllowedLocalDirectory(string $path): bool
    {
        $realPath = realpath($path);
        if ($realPath === false || !is_dir($realPath)) {
            return false;
        }

        foreach ((array) gm_config('allowed_project_roots', []) as $allowedRoot) {
            $root = rtrim((string) realpath((string) $allowedRoot), DIRECTORY_SEPARATOR);
            if ($root !== '' && ($realPath === $root || str_starts_with($realPath, $root.DIRECTORY_SEPARATOR))) {
                return true;
            }
        }

        return false;
    }

    private function document(): array
    {
        $document = $this->store->read('projects.json', ['projects' => []]);
        $document['projects'] = is_array($document['projects'] ?? null) ? $document['projects'] : [];

        return $document;
    }

    private function validateLocalDirectory(string $path): string
    {
        $path = trim($path);
        if (!$this->isAllowedLocalDirectory($path)) {
            throw new RuntimeException('O diretorio local deve existir dentro de uma raiz de projetos permitida.');
        }

        return (string) realpath($path);
    }

    private function validateBasePath(string $path): string
    {
        $path = '/'.trim(str_replace('\\', '/', $path), '/');
        if (str_contains($path, '..') || !preg_match('#^/[A-Za-z0-9._/-]+$#', $path)) {
            throw new RuntimeException('A raiz web local e invalida. Use um caminho como /apprpg.');
        }

        return $path;
    }

    private function normalizeRemoteDirectory(string $path): string
    {
        $path = '/'.trim(str_replace('\\', '/', $path), '/');
        $path = preg_replace('#/+#', '/', $path) ?: '/';
        if (str_contains($path, '..')) {
            throw new RuntimeException('O diretorio remoto nao pode conter ..');
        }

        return $path;
    }

    private function slug(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?: '';
        $value = trim($value, '-');
        if ($value === '' || strlen($value) > 80) {
            throw new RuntimeException('Identificador do projeto invalido.');
        }

        return $value;
    }
}
