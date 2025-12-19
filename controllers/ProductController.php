<?php
namespace app\controllers;

use Yii;
use yii\rest\ActiveController;
use yii\filters\Cors;
use yii\filters\auth\HttpBearerAuth;
use app\models\Product;
use app\models\Promotion;

class ProductController extends ActiveController
{
    public $modelClass = 'app\models\Product';
    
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
        
        // GET запросы доступны всем, остальные только админам
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['index', 'view', 'available'],
        ];
        
        return $behaviors;
    }
    
    public function actions()
    {
        $actions = parent::actions();
        
        $actions['index']['prepareDataProvider'] = function($action) {
            $query = Product::find()->where(['is_active' => true]);
            
            if ($categoryId = Yii::$app->request->get('category_id')) {
                $query->andWhere(['category_id' => $categoryId]);
            }
            
            if ($availability = Yii::$app->request->get('availability')) {
                $query->andWhere(['availability' => $availability]);
            }
            
            if ($search = Yii::$app->request->get('search')) {
                $query->andWhere(['like', 'name', $search]);
            }
            
            return new \yii\data\ActiveDataProvider([
                'query' => $query,
                'pagination' => [
                    'pageSize' => Yii::$app->request->get('per-page', 20),
                ],
                'sort' => [
                    'defaultOrder' => ['created_at' => SORT_DESC],
                ],
            ]);
        };
        
        return $actions;
    }
    
    /**
     * Товары в наличии
     * GET /products/available
     */
    public function actionAvailable()
    {
        return Product::find()
            ->where(['availability' => 'in_stock', 'is_active' => true])
            ->andWhere(['>', 'stock_quantity', 0])
            ->all();
    }
    
    /**
     * Создание товара (админ)
     * POST /products
     */
    public function actionCreate()
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $product = new Product();
        $product->load(Yii::$app->request->post(), '');
        
        if (!$product->validate()) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => $product->errors
                ]
            ];
        }
        
        if ($product->save()) {
            Yii::$app->response->setStatusCode(201);
            return [
                'id' => $product->id,
                'message' => 'Товар создан'
            ];
        }
        
        Yii::$app->response->setStatusCode(422);
        return [
            'error' => [
                'code' => 422,
                'message' => 'Validation error',
                'errors' => $product->errors
            ]
        ];
    }
    
    /**
     * Обновление товара (админ)
     */
    public function actionUpdate($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        return parent::actionUpdate($id);
    }
    
    /**
     * Удаление товара (админ)
     */
    public function actionDelete($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $product = Product::findOne($id);
        if (!$product) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        // Удаляем изображение, если есть
        if ($product->image_path && file_exists(Yii::getAlias('@webroot') . $product->image_path)) {
            @unlink(Yii::getAlias('@webroot') . $product->image_path);
        }
        
        if ($product->delete()) {
            return ['message' => 'Товар удален'];
        }
        
        Yii::$app->response->setStatusCode(400);
        return ['error' => 'Ошибка при удалении товара'];
    }
    
    /**
     * Просмотр товара с акциями и отзывами
     */
    public function actionView($id)
    {
        $product = Product::findOne($id);
        if (!$product || !$product->is_active) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        $result = $product->toArray();
        
        $promotion = Promotion::find()
            ->where(['product_id' => $id, 'is_active' => 1])
            ->andWhere(['<=', 'start_date', date('Y-m-d')])
            ->andWhere(['>=', 'end_date', date('Y-m-d')])
            ->one();
        
        if ($promotion && $promotion->isActive()) {
            $result['original_price'] = $product->price;
            $result['discounted_price'] = $promotion->calculateDiscountedPrice($product->price);
            $result['promotion'] = [
                'name' => $promotion->name,
                'discount_percent' => $promotion->discount_type === 'percent' ? $promotion->discount_value : null,
            ];
        }
        
        return $result;
    }
    
    /**
     * Загрузка изображения товара (админ)
     * POST /products/{id}/image
     */
    public function actionUploadImage($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') {
            throw new \yii\web\ForbiddenHttpException('Только для администраторов');
        }
        
        $product = Product::findOne($id);
        if (!$product) {
            throw new \yii\web\NotFoundHttpException('Товар не найден');
        }
        
        $file = \yii\web\UploadedFile::getInstanceByName('image');
        
        if (!$file) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['image' => ['Файл не загружен']]
                ]
            ];
        }
        
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $maxSize = 5 * 1024 * 1024;
        
        if (!in_array($file->type, $allowedTypes)) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['image' => ['Разрешенные форматы: JPEG, PNG']]
                ]
            ];
        }
        
        if ($file->size > $maxSize) {
            Yii::$app->response->setStatusCode(422);
            return [
                'error' => [
                    'code' => 422,
                    'message' => 'Validation error',
                    'errors' => ['image' => ['Максимальный размер файла: 5 МБ']]
                ]
            ];
        }
        
        $uploadDir = Yii::getAlias('@webroot/uploads/products');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $extension = $file->extension;
        $fileName = 'product_' . $id . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . '/' . $fileName;
        
        if ($file->saveAs($filePath)) {
            if ($product->image_path && file_exists(Yii::getAlias('@webroot') . $product->image_path)) {
                @unlink(Yii::getAlias('@webroot') . $product->image_path);
            }
            
            $product->image_path = '/uploads/products/' . $fileName;
            $product->save(false);
            
            return [
                'message' => 'Изображение загружено',
                'image_url' => $product->image_path
            ];
        }
        
        Yii::$app->response->setStatusCode(500);
        return [
            'error' => [
                'code' => 500,
                'message' => 'Ошибка при сохранении файла'
            ]
        ];
    }
}