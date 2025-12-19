<?php
namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

class User extends ActiveRecord implements IdentityInterface
{
    public static function tableName()
    {
        return 'user';
    }

    public function rules()
    {
        return [
            [['username', 'email', 'password', 'first_name', 'last_name'], 'required'],
            [['username', 'email'], 'unique'],
            ['email', 'email'],
            ['phone', 'string', 'max' => 20],
            ['user_pic_path', 'string', 'max' => 255],
            ['email_verified', 'boolean'],
            ['role', 'in', 'range' => ['user', 'admin']],
            [['reset_token_expiry', 'Date_reg'], 'integer'],
            ['token', 'string', 'max' => 64],
            ['reset_token', 'string', 'max' => 64],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'username' => 'Логин',
            'email' => 'Email',
            'password' => 'Пароль',
            'first_name' => 'Имя',
            'last_name' => 'Фамилия',
            'phone' => 'Телефон',
            'user_pic_path' => 'Фото',
            'email_verified' => 'Email подтвержден',
            'role' => 'Роль',
            'Date_reg' => 'Дата регистрации',
        ];
    }

    // IdentityInterface методы
    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        // Ищем по полю token (не access_token!)
        return static::findOne(['token' => $token]);
    }

    public function getId()
    {
        return $this->id;
    }

    public function getAuthKey()
    {
        return null; // Для REST не используется
    }

    public function validateAuthKey($authKey)
    {
        return true; // Для REST не используется
    }

    // Дополнительные методы
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password);
    }

    public function beforeSave($insert)
    {
        if ($insert) {
            if (empty($this->Date_reg)) {
                $this->Date_reg = time();
            }
            if (empty($this->token)) {
                $this->token = Yii::$app->security->generateRandomString(32);
            }
        }
        return parent::beforeSave($insert);
    }
    
    // Не возвращаем пароль в API
    public function fields()
    {
        $fields = parent::fields();
        unset($fields['password']);
        unset($fields['token']);
        unset($fields['reset_token']);
        return $fields;
    }
}