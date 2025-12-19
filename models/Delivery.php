<?php
namespace app\models;

use yii\db\ActiveRecord;

class Delivery extends ActiveRecord
{
    public static function tableName()
    {
        return 'delivery';
    }

    public function rules()
    {
        return [
            [['order_id', 'address'], 'required'],
            ['address', 'string', 'max' => 500],
            ['delivery_method', 'in', 'range' => ['courier', 'pickup', 'post']],
            ['cost', 'number', 'min' => 0],
            ['status', 'in', 'range' => ['pending', 'preparing', 'in_transit', 'delivered', 'cancelled']],
            ['tracking_number', 'string', 'max' => 100],
            [['delivered_at', 'created_at', 'updated_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'order_id' => 'Заказ',
            'address' => 'Адрес',
            'delivery_method' => 'Способ доставки',
            'cost' => 'Стоимость доставки',
            'status' => 'Статус',
            'tracking_number' => 'Номер отслеживания',
            'delivered_at' => 'Дата доставки',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
        ];
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
}

