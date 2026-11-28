<?php

namespace app\components\services;

use Yii;

class FileService
{
    public string $relImgPath = "img/";

    /**
     * Uploads an image to the server and returns the relative path.
     *
     * @param string $tempPath
     * @param string $fileName
     * @return string|null
     */
    public function uploadImg(string $tempPath, string $fileName) : ?string
    {
        $uploadFilePath = $this->relImgPath . time() . $fileName;

        while (file_exists($uploadFilePath)) {
            $uploadFilePath = $this->relImgPath . time() . $fileName;
        }

        if (move_uploaded_file($tempPath, $uploadFilePath)) {
           return $uploadFilePath;
        }
        Yii::error('Image upload failed in move_uploaded_file, target path: '.$uploadFilePath);
        return null;
    }
}