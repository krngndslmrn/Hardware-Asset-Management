<?php

namespace App\Traits;

trait AppResponses
{
    protected function success($message = "Success", $data = null, $code = 200)
    {
        return response()->json([
            'status'  => true,
            'message' => $message,
            'data'    => $data
        ], $code);
    }

    protected function error($message = "Error", $errors = null, $code = 400)
    {
        return response()->json([
            'status'  => false,
            'message' => $message,
            'errors'  => $errors
        ], $code);
    }
}
