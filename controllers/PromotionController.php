<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Promotion;
use app\models\Product;

class PromotionController extends ActiveController
{
    public $modelClass = 'app\models\Promotion';
    
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['*'],
                'Access-Control-Request-Headers' => ['*'],
            ],
        ];
        
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['index', 'view', 'active'],
        ];
        
        return $behaviors;
    }
    
    public function actions()
    {
        $actions = parent::actions();
        
        $actions['index']['prepareDataProvider'] = function($action) {
            $query = Promotion::find()->where(['is_active' => 1]);
            
            return new \yii\data\ActiveDataProvider([
                'query' => $query,
                'pagination' => ['pageSize' => 20],
                'sort' => ['defaultOrder' => ['created_at' => SORT_DESC]],
            ]);
        };
        
        return $actions;
    }
    
    /**
     * Получение активных акций
     * GET /promotions/active
     */
    public function actionActive()
    {
        $now = date('Y-m-d');
        $promotions = Promotion::find()
            ->where(['is_active' => 1])
            ->andWhere(['<=', 'start_date', $now])
            ->andWhere(['>=', 'end_date', $now])
            ->with('product')
            ->all();
        
        $items = [];
        foreach ($promotions as $promotion) {
            $item = [
                'id' => $promotion->id,
                'name' => $promotion->name,
                'description' => $promotion->description,
                'discount_type' => $promotion->discount_type,
                'discount_value' => $promotion->discount_value,
                'start_date' => $promotion->start_date,
                'end_date' => $promotion->end_date,
            ];
            
            if ($promotion->product_id) {
                $product = $promotion->product;
                if ($product) {
                    $item['product_id'] = $product->id;
                    $item['product_name'] = $product->name;
                    $item['original_price'] = $product->price;
                    $item['discounted_price'] = $promotion->calculateDiscountedPrice($product->price);
                }
            }
            
            $items[] = $item;
        }
        
        return ['items' => $items];
    }
    
    /**
     * Создание акции (админ)
     * POST /promotions
     */
    public function actionCreate()
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $promotion = new Promotion();
        $promotion->load(Yii::$app->request->post(), '');
        
        if ($promotion->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'id' => $promotion->id,
                'message' => 'Акция создана'
            ];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $promotion->errors
            ]
        ];
    }
    
    /**
     * Обновление акции (админ)
     */
    public function actionUpdate($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        return parent::actionUpdate($id);
    }
    
    /**
     * Удаление акции (админ)
     */
    public function actionDelete($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        return parent::actionDelete($id);
    }
}

