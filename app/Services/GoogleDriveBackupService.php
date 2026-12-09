<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleDriveBackupService
{
    /**
     * Check if Google Drive environment credentials are provided.
     */
    public function isConfigured(): bool
    {
        return ! empty(config('services.google_drive.client_id'))
            && ! empty(config('services.google_drive.client_secret'))
            && ! empty(config('services.google_drive.refresh_token'));
    }

    /**
     * Get Google Drive connection status and folder information.
     */
    public function getStatus(): array
    {
        $isConfigured = $this->isConfigured();
        $folderId = config('services.google_drive.folder_id');

        if (! $isConfigured) {
            return [
                'configured' => false,
                'folder_id' => $folderId,
                'status_label' => 'Belum Dikonfigurasi',
                'description' => 'Isi GOOGLE_DRIVE_CLIENT_ID, SECRET, & REFRESH_TOKEN di .env untuk mengaktifkan cloud backup.',
            ];
        }

        return [
            'configured' => true,
            'folder_id' => $folderId ?: 'Root (Drive Utama)',
            'status_label' => 'Terhubung & Aktif',
            'description' => 'Setiap backup ZIP akan otomatis dikirimkan ke Google Drive dan disimpan di storage lokal.',
        ];
    }

    /**
     * Exchange refresh token for an access token via Google OAuth 2.0.
     */
    public function getAccessToken(): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google_drive.client_id'),
                'client_secret' => config('services.google_drive.client_secret'),
                'refresh_token' => config('services.google_drive.refresh_token'),
                'grant_type' => 'refresh_token',
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            Log::error('Google Drive OAuth token exchange failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('Google Drive token request exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Upload a backup file (ZIP) to Google Drive.
     *
     * @param string $localFilePath Absolute path to the local ZIP file.
     * @param string $fileName Filename to display on Google Drive.
     * @return array [success => bool, message => string, file_id => ?string]
     */
    public function upload(string $localFilePath, string $fileName): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Google Drive tidak dikonfigurasi. File hanya disimpan di storage lokal.',
                'file_id' => null,
            ];
        }

        if (! file_exists($localFilePath)) {
            return [
                'success' => false,
                'message' => 'Berkas backup lokal tidak ditemukan: ' . $localFilePath,
                'file_id' => null,
            ];
        }

        $accessToken = $this->getAccessToken();
        if (! $accessToken) {
            return [
                'success' => false,
                'message' => 'Gagal memperoleh access token Google Drive dari refresh token.',
                'file_id' => null,
            ];
        }

        $stream = @fopen($localFilePath, 'r');
        if (! $stream) {
            return [
                'success' => false,
                'message' => 'Gagal membaca berkas arsip backup lokal: ' . $localFilePath,
                'file_id' => null,
            ];
        }

        try {
            $metadata = [
                'name' => $fileName,
                'mimeType' => 'application/zip',
            ];

            $folderId = config('services.google_drive.folder_id');
            if (! empty($folderId)) {
                $metadata['parents'] = [$folderId];
            }

            // Google Drive Multipart Upload using stream resource to prevent Out-Of-Memory on large ZIPs
            $response = Http::withToken($accessToken)
                ->timeout(300)
                ->attach('metadata', json_encode($metadata), 'metadata.json', ['Content-Type' => 'application/json; charset=UTF-8'])
                ->attach('file', $stream, $fileName, ['Content-Type' => 'application/zip'])
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');

            if ($response->successful()) {
                $fileId = $response->json('id');
                Log::info("Backup ZIP '{$fileName}' successfully uploaded to Google Drive. ID: {$fileId}");

                return [
                    'success' => true,
                    'message' => "Berkas berhasil diunggah ke Google Drive (ID: {$fileId})",
                    'file_id' => $fileId,
                ];
            }

            Log::error('Google Drive file upload failed: ' . $response->body());

            return [
                'success' => false,
                'message' => 'Google Drive API error: ' . ($response->json('error.message') ?? $response->body()),
                'file_id' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Exception while uploading backup to Google Drive: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Gagal mengunggah ke Google Drive: ' . $e->getMessage(),
                'file_id' => null,
            ];
        } finally {
            if (isset($stream) && is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
