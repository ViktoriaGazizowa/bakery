<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Category;
use app\models\Product;

class CategoryController extends ActiveController
{
    public $modelClass = 'app\models\Category';
    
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
            'except' => ['index', 'view', 'products'],
        ];
        
        return $behaviors;
    }
    
    public function actions()
    {
        $actions = parent::actions();
        unset($actions['create'], $actions['update'], $actions['delete']);
        return $actions;
    }
    
    /**
     * Товары категории
     * GET /categories/{id}/products
     */
    public function actionProducts($id)
    {
        $category = Category::findOne($id);
        
        if (!$category) {
            throw new \yii\web\NotFoundHttpException('Категория не найдена');
        }
        
        return Product::find()
            ->where(['category_id' => $id, 'is_active' => true])
            ->all();
    }
    
    /**
     * Создание категории (админ)
     * POST /categories
     */
    public function actionCreate()
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $category = new Category();
        $category->load(Yii::$app->request->post(), '');
        
        if ($category->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'id' => $category->id,
                'message' => 'Категория создана'
            ];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $category->errors
            ]
        ];
    }
    
    /**
     * Обновление категории (админ)
     * PUT /categories/{id}
     */
    public function actionUpdate($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $category = Category::findOne($id);
        if (!$category) {
            throw new \yii\web\NotFoundHttpException('Категория не найдена');
        }
        
        $category->load(Yii::$app->request->post(), '');
        
        if ($category->save()) {
            return ['message' => 'Категория обновлена'];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $category->errors
            ]
        ];
    }
    
    /**
     * Удаление категории (админ)
     * DELETE /categories/{id}
     */
    public function actionDelete($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $category = Category::findOne($id);
        if (!$category) {
            throw new \yii\web\NotFoundHttpException('Категория не найдена');
        }
        
        $productsCount = Product::find()->where(['category_id' => $id])->count();
        if ($productsCount > 0) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Невозможно удалить категорию, в ней есть товары'
                ]
            ];
        }
        
        if ($category->delete()) {
            return ['message' => 'Категория удалена'];
        }
        
        Yii::$app->response->setStatusCode(400);
        return ['error' => 'Ошибка при удалении категории'];
    }
}