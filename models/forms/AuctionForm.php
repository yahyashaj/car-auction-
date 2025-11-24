<?php

namespace app\models\forms;

use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class AuctionForm extends Model
{
    public const SCENARIO_CREATE = 'create';
    public const SCENARIO_UPDATE = 'update';

    public $make;
    public $model;
    public $year;
    public $mileage;
    public $vin;
    public $description;
    public $condition;

    public $start_time;
    public $end_time;
    public $starting_price;
    public $reserve_price;

    /** @var UploadedFile[] */
    public $images = [];

    public function rules(): array
    {
        return [
            [['make', 'model', 'year', 'start_time', 'end_time', 'starting_price'], 'required'],
            [['year', 'mileage'], 'integer'],
            [['description'], 'string'],
            [['start_time', 'end_time'], 'datetime', 'format' => 'php:Y-m-d H:i'],
            [['starting_price', 'reserve_price'], 'number', 'min' => 0],
            ['end_time', 'compare', 'compareAttribute' => 'start_time', 'operator' => '>', 'type' => 'string'],
            ['images', 'required', 'on' => self::SCENARIO_CREATE, 'message' => 'Upload at least one image.'],
            [['images'], 'each', 'rule' => ['image', 'extensions' => 'png,jpg,jpeg,webp', 'maxSize' => 5 * 1024 * 1024]],
            [['make', 'model', 'condition'], 'string', 'max' => 64],
            ['vin', 'string', 'max' => 32],
        ];
    }

    public function scenarios(): array
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_CREATE] = $scenarios[self::SCENARIO_DEFAULT];
        $scenarios[self::SCENARIO_UPDATE] = $scenarios[self::SCENARIO_DEFAULT];
        return $scenarios;
    }

    public function attributeLabels(): array
    {
        return [
            'make' => 'Make',
            'model' => 'Model',
            'year' => 'Year',
            'mileage' => 'Mileage',
            'start_time' => 'Auction Start',
            'end_time' => 'Auction End',
            'starting_price' => 'Starting Price',
            'reserve_price' => 'Reserve Price',
            'images' => 'Car Images',
        ];
    }

    /**
     * Helper for controllers to populate UploadedFile instances.
     */
    public function loadImages(): void
    {
        $this->images = UploadedFile::getInstances($this, 'images');
    }

    public function getStartTimestamp(): int
    {
        return strtotime($this->start_time);
    }

    public function getEndTimestamp(): int
    {
        return strtotime($this->end_time);
    }
}

