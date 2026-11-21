<?php
declare(strict_types=1);

namespace OCA\OpsSuite\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\Http;
use OCP\Files\IRootFolder;
use OCP\Files\FileInfo;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

class FilesController extends Controller {
    public const SOP_FOLDER  = 'PMS Procedures';
    public const APP_FOLDER  = 'Maintain Ops Suite';
    public const APP_SUBFOLDERS = ['Photos', 'Documents', 'Models', 'Imports', 'LOTO'];

    public function __construct(
        string               $appName,
        IRequest             $request,
        private readonly IRootFolder   $rootFolder,
        private readonly IUserSession  $userSession
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * Returns info about the SOP folder, creating it if it doesn't exist.
     */
    #[NoAdminRequired]
    public function sopFolder(): DataResponse {
        $uid = $this->userSession->getUser()?->getUID();
        if (!$uid) {
            return new DataResponse(['error' => 'Not authenticated'], Http::STATUS_UNAUTHORIZED);
        }

        try {
            $userFolder = $this->rootFolder->getUserFolder($uid);

            // Create PMS Procedures folder if it doesn't exist
            if (!$userFolder->nodeExists(self::SOP_FOLDER)) {
                $userFolder->newFolder(self::SOP_FOLDER);
            }

            $folder = $userFolder->get(self::SOP_FOLDER);
            return new DataResponse([
                'path'  => '/' . self::SOP_FOLDER,
                'name'  => self::SOP_FOLDER,
                'files' => $this->listFiles($folder),
            ]);
        } catch (\Exception $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Lists files in a given path. Empty path returns user root listing.
     */
    #[NoAdminRequired]
    public function listFolder(): DataResponse {
        $uid  = $this->userSession->getUser()?->getUID();
        $path = $this->request->getParam('path', '');

        if (!$uid) {
            return new DataResponse(['error' => 'Not authenticated'], Http::STATUS_UNAUTHORIZED);
        }

        // Strip leading/trailing slashes
        $path = trim($path, '/');

        try {
            $userFolder = $this->rootFolder->getUserFolder($uid);

            // Empty path → list user root
            if ($path === '') {
                return new DataResponse([
                    'path'  => '/',
                    'files' => $this->listFiles($userFolder),
                ]);
            }

            if (!$userFolder->nodeExists($path)) {
                return new DataResponse(['error' => 'Path not found: ' . $path], Http::STATUS_NOT_FOUND);
            }
            $folder = $userFolder->get($path);
            if ($folder->getType() !== FileInfo::TYPE_FOLDER) {
                return new DataResponse(['error' => 'Not a folder'], Http::STATUS_BAD_REQUEST);
            }
            return new DataResponse([
                'path'  => '/' . $path,
                'files' => $this->listFiles($folder),
            ]);
        } catch (\Exception $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * POST /api/files/ensure-folders — creates the standard Maintain Ops Suite folder structure.
     */
    #[NoAdminRequired]
    public function ensureFolders(): DataResponse {
        $uid = $this->userSession->getUser()?->getUID();
        if (!$uid) {
            return new DataResponse(['error' => 'Not authenticated'], Http::STATUS_UNAUTHORIZED);
        }
        try {
            $userFolder = $this->rootFolder->getUserFolder($uid);
            $created    = [];

            // Ensure SOP folder
            if (!$userFolder->nodeExists(self::SOP_FOLDER)) {
                $userFolder->newFolder(self::SOP_FOLDER);
                $created[] = self::SOP_FOLDER;
            }

            // Ensure app root
            if (!$userFolder->nodeExists(self::APP_FOLDER)) {
                $userFolder->newFolder(self::APP_FOLDER);
                $created[] = self::APP_FOLDER;
            }
            $appFolder = $userFolder->get(self::APP_FOLDER);

            // Ensure subfolders
            foreach (self::APP_SUBFOLDERS as $sub) {
                if (!$appFolder->nodeExists($sub)) {
                    $appFolder->newFolder($sub);
                    $created[] = self::APP_FOLDER . '/' . $sub;
                }
            }

            return new DataResponse([
                'created' => $created,
                'app_folder' => self::APP_FOLDER,
                'structure' => [
                    self::APP_FOLDER => self::APP_SUBFOLDERS,
                    self::SOP_FOLDER => [],
                ],
            ]);
        } catch (\Exception $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Returns the direct Nextcloud Files URL to open a file in the viewer.
     */
    #[NoAdminRequired]
    public function openUrl(): DataResponse {
        $path = $this->request->getParam('path', '');
        if (!$path) {
            return new DataResponse(['error' => 'path required'], Http::STATUS_BAD_REQUEST);
        }
        // Return the NC files URL — frontend opens it in a new tab
        return new DataResponse([
            'url' => '/apps/files/?dir=' . urlencode(dirname($path))
                   . '&openfile=' . urlencode(basename($path)),
        ]);
    }

    /**
     * Gets TDP folder contents for an asset.
     */
    #[NoAdminRequired]
    public function getTdpContents(): DataResponse {
        $uid       = $this->userSession->getUser()?->getUID();
        $assetId   = $this->request->getParam('asset_id');
        $assetName = $this->request->getParam('asset_name', 'Asset');

        if (!$uid) {
            return new DataResponse(['error' => 'Not authenticated'], Http::STATUS_UNAUTHORIZED);
        }

        $folderName = 'TDP/' . $assetId . ' — ' . preg_replace('/[^\w\s\-]/', '', $assetName);
        $subFolders = ['Drawings', 'Tech Manuals', 'Test Plans', 'Training', 'PM SOPs', 'Other'];

        try {
            $userFolder = $this->rootFolder->getUserFolder($uid);
            $result = [];

            foreach ($subFolders as $sub) {
                $subPath = $folderName . '/' . $sub;
                $files = [];
                if ($userFolder->nodeExists($subPath)) {
                    $folder = $userFolder->get($subPath);
                    $files = $this->listFiles($folder);
                }
                $result[] = [
                    'name'  => $sub,
                    'path'  => '/' . $subPath,
                    'url'   => '/apps/files/?dir=' . urlencode('/' . $subPath),
                    'files' => $files,
                ];
            }

            return new DataResponse([
                'folder' => '/' . $folderName,
                'url'    => '/apps/files/?dir=' . urlencode('/' . $folderName),
                'sections' => $result,
            ]);
        } catch (\Exception $e) {
            return new DataResponse(['sections' => [], 'error' => $e->getMessage()]);
        }
    }

    /**
     * Creates TDP folder structure for an asset.
     */
    #[NoAdminRequired]
    public function createTdpFolder(): DataResponse {
        $uid      = $this->userSession->getUser()?->getUID();
        $assetId  = $this->request->getParam('asset_id');
        $assetName = $this->request->getParam('asset_name', 'Asset');

        if (!$uid) {
            return new DataResponse(['error' => 'Not authenticated'], Http::STATUS_UNAUTHORIZED);
        }

        $folderName = 'TDP/' . $assetId . ' — ' . preg_replace('/[^\w\s\-]/', '', $assetName);
        $subFolders = ['Drawings', 'Tech Manuals', 'Test Plans', 'Training', 'PM SOPs', 'Other'];

        try {
            $userFolder = $this->rootFolder->getUserFolder($uid);

            // Create TDP root
            if (!$userFolder->nodeExists('TDP')) {
                $userFolder->newFolder('TDP');
            }

            // Create asset folder
            if (!$userFolder->nodeExists($folderName)) {
                $userFolder->newFolder($folderName);
            }

            // Create subfolders
            foreach ($subFolders as $sub) {
                $subPath = $folderName . '/' . $sub;
                if (!$userFolder->nodeExists($subPath)) {
                    $userFolder->newFolder($subPath);
                }
            }

            return new DataResponse([
                'path'   => '/' . $folderName,
                'url'    => '/apps/files/?dir=' . urlencode('/' . $folderName),
                'folders'=> $subFolders,
            ]);
        } catch (\Exception $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Serves a file inline (for PDF/image viewing in browser).
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function serveFile(): DataDownloadResponse {
        $uid  = $this->userSession->getUser()?->getUID();
        $path = $this->request->getParam('path', '');
        $path = ltrim($path, '/');

        try {
            $userFolder = $this->rootFolder->getUserFolder($uid);
            $file       = $userFolder->get($path);
            $mime       = $file->getMimetype();
            $name       = $file->getName();
            $response   = new DataDownloadResponse($file->getContent(), $name, $mime);
            $response->addHeader('Content-Disposition', 'inline; filename="' . addslashes($name) . '"');
            return $response;
        } catch (\Exception $e) {
            return new DataDownloadResponse('', 'error.txt', 'text/plain');
        }
    }

    private function listFiles(\OCP\Files\Folder $folder): array {
        $items = [];
        foreach ($folder->getDirectoryListing() as $node) {
            $items[] = [
                'name'  => $node->getName(),
                'path'  => $node->getPath(),
                // Strip /uid/files prefix to get the user-relative path
                'rel'   => preg_replace('#^/[^/]+/files#', '', $node->getPath()),
                'type'  => $node->getType() === FileInfo::TYPE_FOLDER ? 'folder' : 'file',
                'mime'  => $node->getType() === FileInfo::TYPE_FOLDER ? 'folder' : $node->getMimetype(),
                'mtime' => $node->getMTime(),
                'size'  => $node->getSize(),
                'fileid'=> $node->getId(),
            ];
        }
        // Folders first, then files, both alphabetical
        usort($items, function($a, $b) {
            if ($a['type'] !== $b['type']) return $a['type'] === 'folder' ? -1 : 1;
            return strcasecmp($a['name'], $b['name']);
        });
        return $items;
    }
}
