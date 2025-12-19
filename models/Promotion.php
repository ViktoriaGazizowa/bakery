<?php
namespace app\models;

use yii\db\ActiveRecord;

class Promotion extends ActiveRecord
{
    public static function tableName()
    {
        return 'promotion';
    }

    public function rules()
    {
        return [
            [['name', 'discount_type', 'discount_value', 'start_date', 'end_date'], 'required'],
            ['name', 'string', 'max' => 255],
            ['description', 'string'],
            ['discount_type', 'in', 'range' => ['percent', 'fixed']],
            ['discount_value', 'number', 'min' => 0],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d'],
            ['is_active', 'boolean'],
            [['created_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'product_id' => 'Товар',
            'name' => 'Название акции',
            'description' => 'Описание',
            'discount_type' => 'Тип скидки',
            'discount_value' => 'Значение скидки',
            'start_date' => 'Дата начала',
            'end_date' => 'Дата окончания',
            'is_active' => 'Активна',
            'created_at' => 'Дата создания',
        ];
    }

    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    /**
     * Проверяет, активна ли акция в данный момент
     */
    public function isActive()
    {
        $now = date('Y-m-d');
        return $this->is_active 
            && $this->start_date <= $now 
            && $this->end_date >= $now;
    }

    /**
     * Вычисляет цену со скидкой
     */
    public function calculateDiscountedPrice($originalPrice)
    {
        if ($this->discount_type === 'percent') {
            return $originalPrice * (1 - $this->discount_value / 100);
        } else {
            return max(0, $originalPrice - $this->discount_value);
        }
    }
}

