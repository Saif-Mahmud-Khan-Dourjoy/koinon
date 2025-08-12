<?php

namespace koinon\models\shared;

use koinon\lehrauftraege\models\LehrauftraegeModel;
use mysqli_ext;

class SavedSearchModel
{
    private readonly array $models;

    public function __construct(private readonly mysqli_ext $db)
    {
        $this->models = [
            'lehrauftraege' => LehrauftraegeModel::class,
        ];
    }

    public function resolveClassToAlias(string $className): string|false
    {
        return array_search($className, $this->models, true) ?: false;
    }
    public function saveSearch(int $userId, string $modelClass, string $searchName, string $search_json): bool
    {
        $alias = $this->resolveClassToAlias($modelClass);
        if (!$alias) {
            return false;
        }
        $stmt = $this->db->prepare("INSERT INTO saved_search(user_id, model, name, search) VALUES(?,?,?,?)");
        $stmt->bind_param('isss', $userId, $alias, $searchName, $search_json);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    public function updateSearch(int $userId, string $searchId, string $searchName, string $search_json): bool
    {
        $stmt = $this->db->prepare("UPDATE saved_search SET user_id = ?, name = ?, search = ? WHERE id=?");
        $stmt->bind_param('isss', $userId, $searchName, $search_json, $searchId);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    public function deleteSearch(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE saved_search SET active = 0 WHERE id=?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
    //returning even empty array for convenient iteration in view
    public function getSavedSearches(int $userId, string $modelClass): array
    {
        $alias = $this->resolveClassToAlias($modelClass);
        if (!$alias) {
            return [];
        }
        $stmt = $this->db->prepare("SELECT * FROM saved_search WHERE active AND user_id = ? AND model = ?
                                    ORDER BY CASE WHEN updated_at IS NOT NULL THEN updated_at ELSE created_at END DESC,
                                         created_at DESC");
        $stmt->bind_param('is', $userId, $alias);
        if (!$stmt->execute()) {
            $stmt->close();
            return [];
        }
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $data;
    }
    public function getSavedSearchById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM saved_search WHERE id =?");
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }

}
