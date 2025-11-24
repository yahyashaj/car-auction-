<?php

namespace app\services;

use app\components\Storage;
use app\models\Auction;
use app\models\Car;
use app\models\CarImage;
use app\models\forms\AuctionForm;
use app\models\User;
use Imagine\Image\Box;
use Imagine\Image\ManipulatorInterface;
use Yii;
use yii\base\Component;
use yii\db\Exception;
use yii\imagine\Image;

class AuctionService extends Component
{
    public ?Storage $storage = null;

    public function init(): void
    {
        parent::init();
        if ($this->storage === null) {
            $this->storage = Yii::$app->storage;
        }
    }

    /**
     * Creates a car + auction from form input.
     *
     * @throws Exception
     */
    public function create(AuctionForm $form, User $user): Auction
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $car = new Car([
                'user_id' => $user->id,
                'make' => $form->make,
                'model' => $form->model,
                'year' => $form->year,
                'mileage' => $form->mileage,
                'vin' => $form->vin,
                'description' => $form->description,
                'condition' => $form->condition,
            ]);
            if (!$car->save()) {
                throw new Exception('Unable to save car: ' . json_encode($car->errors));
            }

            $auction = new Auction([
                'car_id' => $car->id,
                'user_id' => $user->id,
                'start_time' => $form->getStartTimestamp(),
                'end_time' => $form->getEndTimestamp(),
                'starting_price' => $form->starting_price,
                'current_price' => $form->starting_price,
                'reserve_price' => $form->reserve_price,
                'status' => Auction::STATUS_PENDING,
            ]);

            if (!$auction->save()) {
                throw new Exception('Unable to save auction: ' . json_encode($auction->errors));
            }

            foreach ($form->images as $index => $file) {
                $stored = $this->storage->saveUploadedFile($file, 'cars/' . $user->id);
                $thumbnailPath = $this->generateThumbnail($stored['path']);

                $image = new CarImage([
                    'car_id' => $car->id,
                    'path' => $stored['path'],
                    'thumbnail_path' => $thumbnailPath,
                    'storage_driver' => $stored['driver'] ?? 'local',
                    'sort_order' => $index,
                    'created_at' => time(),
                ]);
                if (!$image->save()) {
                    throw new Exception('Unable to save car image.');
                }
            }

            $transaction->commit();
            return $auction;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    private function generateThumbnail(string $relativePath): ?string
    {
        if ($this->storage->isRemote()) {
            return null;
        }

        $basePath = Yii::getAlias(Yii::$app->params['uploadBasePath']);
        $absolutePath = $basePath . '/' . $relativePath;
        if (!is_file($absolutePath)) {
            return null;
        }

        $thumbnailRelative = 'thumbnails/' . $relativePath;
        $thumbnailAbsolute = $basePath . '/' . $thumbnailRelative;
        $dir = dirname($thumbnailAbsolute);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        Image::getImagine()
            ->open($absolutePath)
            ->thumbnail(new Box(800, 600), ManipulatorInterface::THUMBNAIL_OUTBOUND)
            ->save($thumbnailAbsolute, ['quality' => 85]);

        return $thumbnailRelative;
    }
}

