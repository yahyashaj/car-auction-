<?php

namespace app\components;

use Aws\S3\S3Client;
use League\Flysystem\Filesystem;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Yii;
use yii\base\Component;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * Storage component abstracts local/S3 uploads for car images.
 */
class Storage extends Component
{
    public string $uploadBasePath = '@app/web/uploads';
    public string $uploadBaseUrl = '/uploads';
    public array $awsConfig = [];

    private ?Filesystem $filesystem = null;
    private bool $isRemote = false;

    public function init(): void
    {
        parent::init();
        $path = Yii::getAlias($this->uploadBasePath);
        if (!is_dir($path)) {
            FileHelper::createDirectory($path, 0775, true);
        }

        if (!empty($this->awsConfig['bucket']) && !empty($this->awsConfig['key'])) {
            $client = new S3Client([
                'version' => 'latest',
                'region' => $this->awsConfig['region'] ?? 'us-east-1',
                'credentials' => [
                    'key' => $this->awsConfig['key'],
                    'secret' => $this->awsConfig['secret'],
                ],
            ]);
            $adapter = new AwsS3V3Adapter(
                $client,
                $this->awsConfig['bucket'],
                $this->awsConfig['prefix'] ?? ''
            );
            $this->filesystem = new Filesystem($adapter);
            $this->isRemote = true;
        }
    }

    /**
     * Saves an uploaded file to local disk (and optionally to S3) and returns the relative path + URL.
     */
    public function saveUploadedFile(UploadedFile $file, string $directory = ''): array
    {
        $directory = trim($directory, '/');
        $filename = uniqid('', true) . '.' . $file->extension;
        $relativePath = ltrim($directory . '/' . $filename, '/');

        if ($this->filesystem) {
            $stream = fopen($file->tempName, 'rb');
            $this->filesystem->writeStream($relativePath, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            $url = rtrim($this->awsConfig['cdnBaseUrl'] ?? '', '/') . '/' . $relativePath;
            return ['path' => $relativePath, 'url' => $url, 'driver' => 's3'];
        }

        $fullPath = Yii::getAlias($this->uploadBasePath . '/' . $relativePath);
        FileHelper::createDirectory(dirname($fullPath), 0775, true);
        $file->saveAs($fullPath);

        $baseUrl = $this->uploadBaseUrl ?: '/uploads';
        return [
            'path' => $relativePath,
            'url' => rtrim($baseUrl, '/') . '/' . $relativePath,
            'driver' => 'local',
        ];
    }

    public function getUrl(string $relativePath): string
    {
        if ($this->filesystem && !empty($this->awsConfig['cdnBaseUrl'])) {
            return rtrim($this->awsConfig['cdnBaseUrl'], '/') . '/' . ltrim($relativePath, '/');
        }

        return rtrim($this->uploadBaseUrl, '/') . '/' . ltrim($relativePath, '/');
    }

    public function isRemote(): bool
    {
        return $this->isRemote;
    }
}

