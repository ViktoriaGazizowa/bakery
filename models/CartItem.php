<?php
namespace app\models;

use yii\db\ActiveRecord;

class CartItem extends ActiveRecord
{
    public static function tableName()
    {
        return 'cart_item';
    }

    public function rules()
    {
        return [
            [['user_id', 'product_id', 'quantity'], 'required'],
            [['user_id', 'product_id'], 'integer'],
            ['quantity', 'integer', 'min' => 1],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['product_name'] = function() {
            return $this->product ? $this->product->name : '';
        };
        $fields['price'] = function() {
            return $this->product ? $this->product->price : 0;
        };
        $fields['subtotal'] = function() {
            return $this->product ? $this->product->price * $this->quantity : 0;
        };
        return $fields;
    }
}

