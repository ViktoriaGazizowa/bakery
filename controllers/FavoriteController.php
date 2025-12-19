<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Favorite;
use app\models\Product;

class FavoriteController extends ActiveController
{
    public $modelClass = 'app\models\Favorite';
    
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
        ];
        
        return $behaviors;
    }
    
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['index'], $actions['create'], $actions['delete']);
        return $actions;
    }
    
    /**
     * Получение избранного пользователя
     * GET /favorites
     */
    public function actionIndex()
    {
        $favorites = Favorite::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->with('product')
            ->all();
        
        $items = [];
        foreach ($favorites as $favorite) {
            if ($favorite->product && $favorite->product->is_active) {
                $items[] = [
                    'id' => $favorite->product->id,
                    'name' => $favorite->product->name,
                    'price' => $favorite->product->price,
                    'image_url' => $favorite->product->image_path,
                ];
            }
        }
        
        return ['items' => $items];
    }
    
    /**
     * Добавление в избранное
     * POST /favorites
     */
    public function actionCreate()
    {
        $productId = Yii::$app->request->post('product_id');
        
        if (!$productId) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['product_id' => ['Товар не указан']]
                ]
            ];
        }
        
        $product = Product::findOne($productId);
        if (!$product) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        $existing = Favorite::findOne([
            'user_id' => Yii::$app->user->id,
            'product_id' => $productId
        ]);
        
        if ($existing) {
            Yii::$app->response->setStatusCode(200);
            return ['message' => 'Товар уже в избранном'];
        }
        
        $favorite = new Favorite();
        $favorite->user_id = Yii::$app->user->id;
        $favorite->product_id = $productId;
        
        if ($favorite->save()) {
            Yii::$app->response->setStatusCode(201);
            return ['message' => 'Товар добавлен в избранное'];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $favorite->errors
            ]
        ];
    }
    
    /**
     * Удаление из избранного
     * DELETE /favorites/{id}
     */
    public function actionDelete($id)
    {
        $favorite = Favorite::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id
        ]);
        
        if (!$favorite) {
            throw new \yii\web\NotFoundHttpException('Товар не найден в избранном');
        }
        
        if ($favorite->delete()) {
            return ['message' => 'Товар удален из избранного'];
        }
        
        Yii::$app->response->setStatusCode(400);
        return ['error' => 'Ошибка при удалении'];
    }
}

