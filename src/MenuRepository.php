<?php

declare(strict_types=1);

namespace GM;

use RuntimeException;

final class MenuRepository
{
    private JsonStore $store;

    public function __construct()
    {
        $this->store = new JsonStore((string) gm_config('data_path'));
    }

    public function document(string $projectId): array
    {
        $document = $this->store->read('menus/'.$projectId.'.json', $this->emptyDocument($projectId));
        $document['items'] = is_array($document['items'] ?? null) ? $document['items'] : [];
        $document['next_id'] = max((int) ($document['next_id'] ?? 1), $this->maxId($document['items']) + 1);
        $document['version'] = max(0, (int) ($document['version'] ?? 0));

        return $document;
    }

    public function items(string $projectId): array
    {
        return $this->document($projectId)['items'];
    }

    public function find(string $projectId, int $id): ?array
    {
        foreach ($this->items($projectId) as $item) {
            if ((int) $item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    public function tree(string $projectId): array
    {
        return $this->children($this->items($projectId), null);
    }

    public function saveItem(string $projectId, array $input): array
    {
        $document = $this->document($projectId);
        $id = (int) ($input['id'] ?? 0);
        $existingIndex = null;
        $existing = null;

        foreach ($document['items'] as $index => $item) {
            if ((int) $item['id'] === $id && $id > 0) {
                $existingIndex = $index;
                $existing = $item;
                break;
            }
        }

        $parentId = ($input['parent_id'] ?? '') === '' ? null : (int) $input['parent_id'];
        if ($parentId !== null && $this->findIn($document['items'], $parentId) === null) {
            throw new RuntimeException('O item pai nao existe.');
        }
        if ($existing !== null && ($parentId === $id || in_array($parentId, $this->descendantIds($document['items'], $id), true))) {
            throw new RuntimeException('Um item nao pode ser movido para dentro de sua propria estrutura.');
        }

        $depth = $this->depthForParent($document['items'], $parentId);
        if ($depth > (int) gm_config('max_menu_depth', 4)) {
            throw new RuntimeException('O menu aceita no maximo quatro niveis.');
        }

        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw new RuntimeException('O nome deve ter entre 2 e 120 caracteres.');
        }
        $type = (string) ($input['type'] ?? 'separator');
        if (!in_array($type, ['separator', 'screen'], true)) {
            throw new RuntimeException('Tipo de item invalido.');
        }

        $route = trim((string) ($input['route'] ?? ''));
        if ($type === 'screen' && $route === '') {
            throw new RuntimeException('Itens do tipo tela precisam de uma rota.');
        }
        $this->validateRoute($route);

        if ($id < 1) {
            $id = (int) $document['next_id'];
            $document['next_id'] = $id + 1;
        }

        $order = ($input['order'] ?? '') === ''
            ? $this->nextSiblingOrder($document['items'], $parentId)
            : max(0, (int) $input['order']);
        $now = date(DATE_ATOM);
        $item = [
            'id' => $id,
            'parent_id' => $parentId,
            'name' => $name,
            'description' => trim((string) ($input['description'] ?? '')),
            'route' => $route,
            'icon' => $this->validateIcon((string) ($input['icon'] ?? 'fa-solid fa-circle')),
            'order' => $order,
            'status' => !empty($input['active']) ? 'active' : 'inactive',
            'type' => $type,
            'level' => $this->levelForDepth($depth),
            'permission_key' => 'menu:'.$id,
            'created_at' => $existing['created_at'] ?? $now,
            'updated_at' => $now,
        ];

        if ($existingIndex === null) {
            $document['items'][] = $item;
        } else {
            $document['items'][$existingIndex] = $item;
        }
        $document['updated_at'] = $now;
        $this->saveDocument($projectId, $document);

        return $item;
    }

    public function deleteItem(string $projectId, int $id): int
    {
        $document = $this->document($projectId);
        if ($this->findIn($document['items'], $id) === null) {
            throw new RuntimeException('Item de menu nao encontrado.');
        }

        $ids = array_merge([$id], $this->descendantIds($document['items'], $id));
        $document['items'] = array_values(array_filter(
            $document['items'],
            static fn (array $item): bool => !in_array((int) $item['id'], $ids, true)
        ));
        $document['updated_at'] = date(DATE_ATOM);
        $this->saveDocument($projectId, $document);

        return count($ids);
    }

    public function move(string $projectId, int $id, string $direction): void
    {
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new RuntimeException('Direcao invalida.');
        }
        $document = $this->document($projectId);
        $current = $this->findIn($document['items'], $id) ?? throw new RuntimeException('Item nao encontrado.');
        $siblings = array_values(array_filter(
            $document['items'],
            static fn (array $item): bool => ($item['parent_id'] ?? null) === ($current['parent_id'] ?? null)
        ));
        usort($siblings, [$this, 'compareItems']);
        $position = array_search($id, array_map(static fn (array $item): int => (int) $item['id'], $siblings), true);
        $targetPosition = $direction === 'up' ? $position - 1 : $position + 1;
        if ($position === false || !isset($siblings[$targetPosition])) {
            return;
        }

        $orderedIds = array_map(static fn (array $item): int => (int) $item['id'], $siblings);
        [$orderedIds[$position], $orderedIds[$targetPosition]] = [$orderedIds[$targetPosition], $orderedIds[$position]];
        foreach ($document['items'] as &$item) {
            $newPosition = array_search((int) $item['id'], $orderedIds, true);
            if ($newPosition !== false) {
                $item['order'] = $newPosition + 1;
                $item['updated_at'] = date(DATE_ATOM);
            }
        }
        unset($item);
        $document['updated_at'] = date(DATE_ATOM);
        $this->saveDocument($projectId, $document);
    }

    public function duplicate(string $projectId, int $id): array
    {
        $document = $this->document($projectId);
        $source = $this->findIn($document['items'], $id) ?? throw new RuntimeException('Item nao encontrado.');
        $mapping = [];
        $sourceIds = array_merge([$id], $this->descendantIds($document['items'], $id));
        $copies = [];

        foreach ($sourceIds as $sourceId) {
            $item = $this->findIn($document['items'], $sourceId);
            if ($item === null) {
                continue;
            }
            $newId = (int) $document['next_id']++;
            $mapping[$sourceId] = $newId;
            $copy = $item;
            $copy['id'] = $newId;
            $copy['parent_id'] = $sourceId === $id
                ? $source['parent_id']
                : ($mapping[(int) $item['parent_id']] ?? $item['parent_id']);
            $copy['name'] = $sourceId === $id ? $item['name'].' (copia)' : $item['name'];
            $copy['permission_key'] = 'menu:'.$newId;
            $copy['order'] = $sourceId === $id ? $this->nextSiblingOrder($document['items'], $source['parent_id']) : $item['order'];
            $copy['created_at'] = date(DATE_ATOM);
            $copy['updated_at'] = date(DATE_ATOM);
            $copies[] = $copy;
        }

        $document['items'] = array_merge($document['items'], $copies);
        $document['updated_at'] = date(DATE_ATOM);
        $this->saveDocument($projectId, $document);

        return $copies[0];
    }

    public function importLegacy(string $projectId, array $rows): void
    {
        $items = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $parentId = ($row['id_menu_pai'] ?? null) === null ? null : (int) $row['id_menu_pai'];
            $items[] = [
                'id' => $id,
                'parent_id' => $parentId,
                'name' => (string) $row['nome'],
                'description' => (string) ($row['descricao'] ?? ''),
                'route' => (string) ($row['rota'] ?? ''),
                'icon' => (string) ($row['icone'] ?? 'fa-solid fa-circle'),
                'order' => (int) ($row['ordem'] ?? 0),
                'status' => ($row['status'] ?? 'Ativo') === 'Ativo' ? 'active' : 'inactive',
                'type' => ($row['tipo'] ?? 'Separador') === 'Tela' ? 'screen' : 'separator',
                'level' => 'module',
                'permission_key' => 'menu:'.$id,
                'created_at' => (string) ($row['data_cadastro'] ?? date(DATE_ATOM)),
                'updated_at' => (string) ($row['data_atualizado'] ?? date(DATE_ATOM)),
            ];
        }
        foreach ($items as &$item) {
            $item['level'] = $this->levelForDepth($this->depthForParent($items, $item['parent_id']));
        }
        unset($item);

        $document = $this->emptyDocument($projectId);
        $document['items'] = $items;
        $document['next_id'] = $this->maxId($items) + 1;
        $document['updated_at'] = date(DATE_ATOM);
        $this->saveDocument($projectId, $document);
    }

    public function diagnostics(string $projectId): array
    {
        $items = $this->items($projectId);
        $messages = [];
        $ids = [];
        foreach ($items as $item) {
            $id = (int) $item['id'];
            if (isset($ids[$id])) {
                $messages[] = ['type' => 'error', 'message' => 'ID duplicado: '.$id.'.'];
            }
            $ids[$id] = true;
            if ($item['type'] === 'screen' && trim((string) $item['route']) === '') {
                $messages[] = ['type' => 'error', 'message' => 'Tela sem rota: '.$item['name'].'.'];
            }
            if ($item['parent_id'] !== null && $this->findIn($items, (int) $item['parent_id']) === null) {
                $messages[] = ['type' => 'error', 'message' => 'Pai inexistente no item '.$item['name'].'.'];
            }
        }

        if ($messages === []) {
            $messages[] = ['type' => 'success', 'message' => 'Estrutura valida, IDs estaveis e pronta para publicacao.'];
        }

        return $messages;
    }

    public function build(array $project, bool $incrementVersion): array
    {
        $document = $this->document((string) $project['id']);
        if ($incrementVersion) {
            $document['version']++;
        }

        $flat = [];
        $this->flattenForBuild($this->children($document['items'], null), $flat);
        $items = array_map(static fn (array $item): array => [
            'id' => (int) $item['id'],
            'id_menu_pai' => $item['parent_id'] === null ? null : (int) $item['parent_id'],
            'nome' => $item['name'],
            'descricao' => $item['description'],
            'rota' => $item['route'],
            'icone' => $item['icon'],
            'ordem' => (int) $item['order'],
            'status' => $item['status'] === 'active' ? 'Ativo' : 'Inativo',
            'tipo' => $item['type'] === 'screen' ? 'Tela' : 'Separador',
            'nivel' => $item['level'],
            'chave_permissao' => $item['permission_key'],
        ], $flat);
        $checksum = hash('sha256', json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return [
            'schema' => 'gm-menu/v1',
            'project' => [
                'id' => $project['id'],
                'slug' => $project['slug'],
                'name' => $project['name'],
                'base_path' => $project['base_path'],
            ],
            'version' => (int) $document['version'],
            'generated_at' => date(DATE_ATOM),
            'checksum' => 'sha256:'.$checksum,
            'items' => $items,
        ];
    }

    public function commitVersion(string $projectId, int $version): void
    {
        $document = $this->document($projectId);
        if ($version < (int) $document['version']) {
            throw new RuntimeException('A versao publicada e anterior a versao registrada.');
        }
        $document['version'] = $version;
        $document['updated_at'] = date(DATE_ATOM);
        $this->saveDocument($projectId, $document);
    }

    public function countByProject(string $projectId): int
    {
        return count($this->items($projectId));
    }

    private function emptyDocument(string $projectId): array
    {
        return [
            'schema' => 'gm-editor/v1',
            'project_id' => $projectId,
            'version' => 0,
            'next_id' => 1,
            'updated_at' => null,
            'items' => [],
        ];
    }

    private function saveDocument(string $projectId, array $document): void
    {
        $this->store->write('menus/'.$projectId.'.json', $document);
    }

    private function children(array $items, ?int $parentId): array
    {
        $children = array_values(array_filter(
            $items,
            static fn (array $item): bool => ($item['parent_id'] ?? null) === $parentId
        ));
        usort($children, [$this, 'compareItems']);
        foreach ($children as &$child) {
            $child['children'] = $this->children($items, (int) $child['id']);
        }
        unset($child);

        return $children;
    }

    private function compareItems(array $a, array $b): int
    {
        return [(int) $a['order'], mb_strtolower((string) $a['name']), (int) $a['id']]
            <=> [(int) $b['order'], mb_strtolower((string) $b['name']), (int) $b['id']];
    }

    private function findIn(array $items, int $id): ?array
    {
        foreach ($items as $item) {
            if ((int) $item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    private function descendantIds(array $items, int $id): array
    {
        $ids = [];
        foreach ($items as $item) {
            if ((int) ($item['parent_id'] ?? 0) !== $id) {
                continue;
            }
            $childId = (int) $item['id'];
            $ids[] = $childId;
            $ids = array_merge($ids, $this->descendantIds($items, $childId));
        }

        return $ids;
    }

    private function depthForParent(array $items, ?int $parentId): int
    {
        $depth = 1;
        $seen = [];
        while ($parentId !== null) {
            if (isset($seen[$parentId])) {
                throw new RuntimeException('Ciclo detectado na estrutura de menus.');
            }
            $seen[$parentId] = true;
            $parent = $this->findIn($items, $parentId) ?? throw new RuntimeException('Item pai inexistente.');
            $parentId = $parent['parent_id'] === null ? null : (int) $parent['parent_id'];
            $depth++;
        }

        return $depth;
    }

    private function levelForDepth(int $depth): string
    {
        return [1 => 'module', 2 => 'menu', 3 => 'group', 4 => 'submenu'][$depth]
            ?? throw new RuntimeException('Profundidade de menu nao suportada.');
    }

    private function nextSiblingOrder(array $items, ?int $parentId): int
    {
        $orders = array_map(
            static fn (array $item): int => (int) $item['order'],
            array_filter($items, static fn (array $item): bool => ($item['parent_id'] ?? null) === $parentId)
        );

        return $orders === [] ? 1 : max($orders) + 1;
    }

    private function validateRoute(string $route): void
    {
        if (preg_match('/[\x00-\x1F]/', $route) || preg_match('/^(javascript|data):/i', $route)) {
            throw new RuntimeException('A rota informada e insegura ou invalida.');
        }
        if (mb_strlen($route) > 500) {
            throw new RuntimeException('A rota pode ter no maximo 500 caracteres.');
        }
    }

    private function validateIcon(string $icon): string
    {
        $icon = trim($icon);
        if ($icon === '') {
            return 'fa-solid fa-circle';
        }
        if (!preg_match('/^[A-Za-z0-9 _-]+$/', $icon) || strlen($icon) > 100) {
            throw new RuntimeException('A classe do icone e invalida.');
        }

        return $icon;
    }

    private function maxId(array $items): int
    {
        return $items === [] ? 0 : max(array_map(static fn (array $item): int => (int) ($item['id'] ?? 0), $items));
    }

    private function flattenForBuild(array $items, array &$flat): void
    {
        foreach ($items as $item) {
            $children = $item['children'] ?? [];
            unset($item['children']);
            $flat[] = $item;
            $this->flattenForBuild($children, $flat);
        }
    }
}
