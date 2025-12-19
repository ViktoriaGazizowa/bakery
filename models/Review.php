<?php
namespace app\models;

use yii\db\ActiveRecord;

class Review extends ActiveRecord
{
    public static function tableName()
    {
        return 'review';
    }

    public function rules()
    {
        return [
            [['product_id', 'user_id', 'rating'], 'required'],
            ['rating', 'integer', 'min' => 1, 'max' => 5],
            ['comment', 'string'],
            ['is_approved', 'boolean'],
            [['created_at', 'updated_at'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'product_id' => 'Товар',
            'user_id' => 'Пользователь',
            'rating' => 'Рейтинг',
            'comment' => 'Комментарий',
            'is_approved' => 'Одобрено',
            'created_at' => 'Дата создания',
            'updated_at' => 'Дата обновления',
        ];
    }

    public function getProduct()
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function fields()
    {
        $fields = parent::fields();
        $fields['user_name'] = function() {
            $user = $this->user;
            return $user ? $user->first_name . ' ' . $user->last_name : 'Анонимный пользователь';
        };
        return $fields;
    }
}

