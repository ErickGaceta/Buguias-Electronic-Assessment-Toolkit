<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;

class GoogleDriveService
{
    private Drive $drive;

    public function __construct()
    {
        $client = new Client();
        $client->setAuthConfig(config('services.google_drive.credentials'));
        $client->setScopes([Drive::DRIVE]);

        $this->drive = new Drive($client);
    }

    public function upload(UploadedFile $file, string $name): string
    {
        $created = $this->drive->files->create(
            new DriveFile([
                'name' => $name,
                'parents' => [config('services.google_drive.folder_id')],
            ]),
            [
                'data' => file_get_contents($file->getRealPath()),
                'mimeType' => $file->getMimeType(),
                'uploadType' => 'multipart',
                'fields' => 'id',
                'supportsAllDrives' => true,
            ],
        );

        return $created->id;
    }

    public function delete(string $fileId): void
    {
        $this->drive->files->delete($fileId, ['supportsAllDrives' => true]);
    }
}