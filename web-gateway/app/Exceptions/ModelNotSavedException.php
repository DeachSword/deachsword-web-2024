<?php
namespace App\Exceptions;

use Exception;
use Illuminate\Http\Response;

class ModelNotSavedException extends SilencedException
{
    public static function makeResponse(?Exception $e, array $modelFields): Response
    {
        $json = [
            'error' => $e ? $e->getMessage() : null,
            'form_error' => [],
        ];

        foreach ($modelFields as $field => $model) {
            $json['form_error'][$field] = $model->validationErrors()->all();
        }

        return response($json, 422);
    }

    public function getStatusCode()
    {
        return 422;
    }
}