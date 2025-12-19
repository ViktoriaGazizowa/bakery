<?php
namespace app\models;

use yii\db\ActiveRecord;

class Payment extends ActiveRecord
{
    public static function tableName()
    {
        return 'payment';
    }

    public function rules()
    {
        return [
            [['order_id', 'amount'], 'required'],
            ['amount', 'number', 'min' => 0],
            ['payment_method', 'in', 'range' => ['card', 'cash', 'online']],
            ['status', 'in', 'range' => ['pending', 'paid', 'refunded', 'failed']],
            ['transaction_id', 'string', 'max' => 255],
            [['paid_at', 'created_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'order_id' => 'Заказ',
            'amount' => 'Сумма',
            'payment_method' => 'Способ оплаты',
            'status' => 'Статус',
            'transaction_id' => 'ID транзакции',
            'paid_at' => 'Дата оплаты',
            'created_at' => 'Дата создания',
        ];
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }
}

