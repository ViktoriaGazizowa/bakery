<?php
namespace app\models;

use yii\db\ActiveRecord;

class OrderItem extends ActiveRecord
{
    public static function tableName()
    {
        return 'order_item';
    }

    public function rules()
    {
        return [
            [['order_id', 'product_id', 'product_name', 'product_price', 'quantity', 'subtotal'], 'required'],
            [['order_id', 'product_id', 'quantity'], 'integer'],
            ['product_price', 'number', 'min' => 0],
            ['subtotal', 'number', 'min' => 0],
            ['product_name', 'string', 'max' => 255],
        ];
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }
}

