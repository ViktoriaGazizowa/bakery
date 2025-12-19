<?php
namespace app\models;

use yii\db\ActiveRecord;

class Category extends ActiveRecord
{
    public static function tableName() { return 'category'; }
    
    public function rules()
    {
        return [
            [['name'], 'required'],
            ['is_active', 'boolean'],
        ];
    }
    
    public function getProducts()
    {
        return $this->hasMany(Product::class, ['category_id' => 'id']);
    }
}