<?php

namespace App\Helpers;

class ApiResponse{
    public static function success($data = null, string $message = 'Success', int $code = 200){
        return response()->json([
            'success' => True,
            'message' => $message,
            'data' => $data
        ], $code);
    }

    public static function error(string $message = 'error', int $code = 400, $errors = null){
        return response()->json([
            'success' => False,
            'message' => $message,
            'errors' => $errors
        ], $code);
    }

    public static function notFound(string $message = 'Resource not found', int $code = 404, $errors = null){
        return response()->json([
            'success' => False,
            'message' => $message,
            'errors' => $errors
        ], $code);
    }
    
    
}