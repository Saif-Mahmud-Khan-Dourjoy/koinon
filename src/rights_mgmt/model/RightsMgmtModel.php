<?php

namespace koinon\rights_mgmt\model;

use koinon\models\common\rights_mgmt\RightsCategory;
use koinon\models\common\rights_mgmt\RightsOverview;

readonly class RightsMgmtModel
{
    public function __construct()
    {
    }

    /**
     *  @return list<RightsCategory>
     */
    public function getAllRightCategory(): array
    {
        return RightsCategory::fetchAll();
    }
    /**
     *  @return list<RightsOverview>
     */
    public function getAllRightRoles(): array
    {
        return RightsOverview::fetchAll();
    }


    /**
     * Deactivate a role by setting its active status to 0
     *
     * @param int $id
     * @return bool Success status of the operation
     */
    public static function deactiveRole(int $id): bool
    {
        return RightsOverview::deactiveRole($id);
    }

    public static function getRole(int $id): ?RightsOverview
    {
        return RightsOverview::loadById($id);
    }

    public static function getCategory(int $id): ?RightsCategory
    {
        return RightsCategory::loadById($id);
    }


    /**
     * @param int $del
     * @return bool
     */
    public function deactiveCategory(int $del): bool
    {
        $delete = RightsCategory::deactive($del);
        $deleteRole = RightsOverview::deactiveRoleByCat($del);
        return $delete && $deleteRole;
    }

    /**
     * Updates or creates a rights overview entry
     *
     * @param array<string, mixed> $data Form data
     * @param int|null $id ID of the entry to update, null for the new entry
     * @return bool Success status of the operation
     */
    public function saveRightsOverview(array $data, ?int $id = null): bool
    {
        $formattedData = [
            'title' => strip_tags((string)($data['title'] ?? '')),
            'category' => (int)($data['category'] ?? 0),
            'central_teaching' => (int)($data['central_teaching'] ?? 0),
            'comment_required' => (int)($data['comment_required'] ?? 0),
            'description' => strip_tags((string)($data['description'] ?? '')),
            'internal_note' => strip_tags((string)($data['internal_note'] ?? '')),
            'max_duration' => (int)($data['max_duration'] ?? 0),
            'contact_mail' => (string)($data['contact_mail'] ?? '')
        ];
        if ($id !== null && $id !== 0) {
            $formattedData['id'] = $id;
            return RightsOverview::update($formattedData);
        }

        return RightsOverview::insert($formattedData);
    }


    /**
     * Updates or creates a right category entry
     *
     * @param array<string, mixed> $data Form data
     * @param int|null $id ID of the entry to update, null for the new entry
     * @return bool Success status of the operation
     */
    public function saveRightsCategory(array $data, ?int $id = null): bool
    {
        $formattedData = [
            'title' => strip_tags((string)($data['title'] ?? '')),
            'sorted' => null,
            'active' => 1
        ];

        if ($id !== null && $id !== 0) {
            $formattedData['id'] = $id;
            return RightsCategory::update($formattedData);
        }

        return RightsCategory::insert($formattedData);
    }


}
