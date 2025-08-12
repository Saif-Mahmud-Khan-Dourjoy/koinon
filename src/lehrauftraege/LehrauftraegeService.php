<?php

namespace koinon\lehrauftraege;

use mysqli_ext;
use koinon\lehrauftraege\models\LehrauftraegeModel;

readonly class LehrauftraegeService
{
    private array $filesConfig;
    private LehrauftraegeModel $model;
    public function __construct(mysqli_ext $db, private string $baseDir)
    {
        $this->model = new LehrauftraegeModel($db);
        $this->filesConfig = $this->model->getFilesConfig();
    }

    public function getFilesForLa(int $laid): array
    {
        $la = $this->model->getLa($laid);
        return explode(',', (string) $la['files']);
    }
    public function updateFilesForLaDb(int $laid, array $laCurrentFiles, array $laNewFiles): bool
    {
        $laCurrentFiles = array_filter($laCurrentFiles, fn ($value) => $value !== '' && $value !== null);
        $newFiles = array_unique(array_merge($laCurrentFiles, $laNewFiles));
        sort($newFiles);
        $filesDb = implode(',', $newFiles);
        return $this->model->updateFiles($filesDb, $laid);
    }
    /**
     * Handles the process of uploading a file from a temporary session path to its final structured location.
     * This method also logs the file upload to the database via the model.
     *
     * @param int $dozentId The ID of the dozent.
     * @param int $roundId The ID of the application round.
     * @param int $lehrauftragId The ID of the Lehrauftrag.
     * @param string $formFieldKey The key from the HTML form (e.g., 'file_cv').
     * @param string $sessionFilePath The temporary path of the uploaded file from $_SESSION.
     * @return string|null The new filename (e.g., '123_45_67_4.pdf') on success, or null on failure.
     */
    public function uploadFileToFolder(
        int $dozentId,
        int $roundId,
        int $lehrauftragId,
        array $fileMetadata,
        string $sessionFilePath,
    ): ?string {
        $targetDir = $this->baseDir . $dozentId . '/' . $roundId . '/' . $lehrauftragId . '/';
        // Ensure the target directory exists
        if (!file_exists($targetDir)) {
            if (!mkdir($targetDir, 0775, true)) {
                error_log("LehrauftraegeService: Failed to create directory: " . $targetDir);
                return null;
            }
        }
        $newFilenameBase =  "{$dozentId}_{$roundId}_{$lehrauftragId}_{$fileMetadata['id']}.pdf";
        $fullTargetPath = $targetDir . $newFilenameBase;
        return rename($sessionFilePath, $fullTargetPath) ? $newFilenameBase : null;
    }
}
