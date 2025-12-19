<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Review;
use app\models\Product;

class ReviewController extends ActiveController
{
    public $modelClass = 'app\models\Review';
    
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
            'except' => ['index', 'view'],
        ];
        
        return $behaviors;
    }
    
    /**
     * Получение отзывов товара
     * GET /products/{id}/reviews
     */
    public function actionIndex($id)
    {
        $product = Product::findOne($id);
        if (!$product) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        $query = Review::find()
            ->where(['product_id' => $id, 'is_approved' => 1])
            ->orderBy(['created_at' => SORT_DESC]);
        
        return new \yii\data\ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
        ]);
    }
    
    /**
     * Создание отзыва
     * POST /products/{id}/reviews
     */
    public function actionCreate($id)
    {
        $product = Product::findOne($id);
        if (!$product) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        $review = new Review();
        $review->product_id = $id;
        $review->user_id = Yii::$app->user->id;
        $review->load(Yii::$app->request->post(), '');
        
        $existingReview = Review::findOne([
            'product_id' => $id,
            'user_id' => Yii::$app->user->id
        ]);
        
        if ($existingReview) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Вы уже оставили отзыв на этот товар'
                ]
            ];
        }
        
        if ($review->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'id' => $review->id,
                'message' => 'Отзыв добавлен'
            ];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $review->errors
            ]
        ];
    }
    
    /**
     * Модерация отзыва (админ)
     * PUT /reviews/{id}/approve
     */
    public function actionApprove($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $review = Review::findOne($id);
        if (!$review) {
            throw new \yii\web\NotFoundHttpException('Отзыв не найден');
        }
        
        $review->is_approved = 1;
        if ($review->save(false)) {
            return ['message' => 'Отзыв одобрен'];
        }
        
        Yii::$app->response->setStatusCode(400);
        return ['error' => 'Ошибка при одобрении отзыва'];
    }
}

