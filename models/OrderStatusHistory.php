<?php
namespace app\models;

use yii\db\ActiveRecord;

class OrderStatusHistory extends ActiveRecord
{
    public static function tableName()
    {
        return 'order_status_history';
    }

    public function rules()
    {
        return [
            [['order_id', 'new_status'], 'required'],
            ['old_status', 'in', 'range' => ['pending', 'confirmed', 'cancelled'], 'allowEmpty' => true],
            ['new_status', 'in', 'range' => ['pending', 'confirmed', 'cancelled']],
            ['changed_by', 'integer'],
            ['comment', 'string'],
            [['created_at'], 'safe'],
        ];
    }

    public function getOrder()
    {
        return $this->hasOne(Order::class, ['id' => 'order_id']);
    }

    public function getChangedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'changed_by']);
    }
}

