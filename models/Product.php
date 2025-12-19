<?php
namespace app\models;

use yii\db\ActiveRecord;
use app\models\Promotion;
use app\models\Category;

class Product extends ActiveRecord
{
    public static function tableName() { return 'product'; }
    
    public function rules()
    {
        return [
            [['name', 'price', 'category_id'], 'required'],
            ['price', 'number', 'min' => 0],
            ['availability', 'in', 'range' => ['in_stock', 'on_order']],
            ['stock_quantity', 'integer', 'min' => 0],
            ['is_active', 'boolean'],
            ['category_id', 'exist', 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id']],
        ];
    }
    
    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }
    
    public function getReviews()
    {
        return $this->hasMany(Review::class, ['product_id' => 'id'])
            ->where(['is_approved' => 1]);
    }
    
    public function getPromotions()
    {
        return $this->hasMany(Promotion::class, ['product_id' => 'id'])
            ->where(['is_active' => 1]);
    }
    
    public function fields()
    {
        $fields = parent::fields();
        return $fields;
    }
}