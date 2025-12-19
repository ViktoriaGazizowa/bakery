<?php
namespace app\models;

use yii\db\ActiveRecord;
use app\models\User;
use app\models\OrderItem;
use app\models\Payment;
use app\models\Delivery;
use app\models\OrderStatusHistory;

class Order extends ActiveRecord
{
    public static function tableName()
    {
        return 'order';
    }

    public function rules()
    {
        return [
            [['user_id', 'customer_name', 'customer_email', 'total_amount'], 'required'],
            ['customer_email', 'email'],
            ['total_amount', 'number', 'min' => 0],
            ['status', 'in', 'range' => ['pending', 'confirmed', 'cancelled']],
            [['confirmation_token'], 'string', 'max' => 255],
            [['confirmed_at', 'cancelled_at', 'created_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'Пользователь',
            'customer_name' => 'Имя клиента',
            'customer_email' => 'Email клиента',
            'total_amount' => 'Сумма заказа',
            'status' => 'Статус',
            'confirmation_token' => 'Токен подтверждения',
            'confirmed_at' => 'Дата подтверждения',
            'created_at' => 'Дата создания',
            'cancelled_at' => 'Дата отмены',
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getOrderItems()
    {
        return $this->hasMany(OrderItem::class, ['order_id' => 'id']);
    }

    public function getPayments()
    {
        return $this->hasMany(Payment::class, ['order_id' => 'id']);
    }

    public function getDelivery()
    {
        return $this->hasOne(Delivery::class, ['order_id' => 'id']);
    }

    public function getStatusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class, ['order_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC]);
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['items'] = 'orderItems';
        return $fields;
    }
}

